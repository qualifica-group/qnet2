<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\PhaseRecovery;

use App\Enums\StatusSystemKey;
use App\Enums\WorkOrderPhaseChangeOrigin;
use App\Enums\WorkOrderStatus;
use App\Enums\WorkOrderWorkPhase;
use App\Models\Contract;
use App\Models\ContractStatus;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPhaseChange;
use App\Models\WorkOrderWorkflowStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rebuilds the phase history of the commesse from the qnet-2 activity log
 * (spec 0459, D-7), for the moments before the live recording started (the
 * first `app` row). Runs after the legacy history is written: a migrated
 * commessa resumes from the last phase its legacy rows reached before the
 * first qnet-2 event. Idempotent: every row is keyed on its activity entry and
 * written insert-or-ignore.
 */
final class WorkOrderPhaseRecovery
{
    private const string WORK_ORDERS_LOG = 'work_orders';

    private const string CONTRACTS_LOG = 'contracts';

    private const string PEOPLE_CHANGE = 'People and request fields change';

    private const string STATUS_CHANGE = 'Work order working status change';

    private const int INSERT_CHUNK = 500;

    /** @var array<int, WorkOrderStatus>|null */
    private ?array $statusGroups = null;

    /** @var array<int, true>|null the users a recovered row may name as author */
    private ?array $userIds = null;

    /**
     * @return array{until: CarbonImmutable, work_orders: int, rows: int, written: int, by_phase: array<string, int>}
     */
    public function handle(): array
    {
        // Step 1: the window, up to the first live row
        $until = $this->until();

        // Step 2: the phase-relevant entries of every commessa, and the contract cancellations
        $entries = $this->entries($until)->groupBy('workOrderId');
        $cancellations = $this->contractCancellations($until);
        $workOrders = WorkOrder::query()->with('supervisors:id')
            ->whereIn('id', $entries->keys()->merge($cancellations->keys())->unique()->all())
            ->get(['id', 'old_id', 'is_force_closed', 'work_phase', 'work_order_workflow_status_id']);

        // Step 3: replay each commessa
        $changes = [];
        foreach ($workOrders as $workOrder) {
            foreach ($this->replay($workOrder, $entries->get($workOrder->id, collect())->all(), $cancellations->get($workOrder->id, [])) as $change) {
                $changes[] = ['work_order_id' => $workOrder->id, 'change' => $change];
            }
        }

        // Step 4: write
        $written = $this->write($changes);

        return [
            'until' => $until,
            'work_orders' => count(array_unique(array_column($changes, 'work_order_id'))),
            'rows' => count($changes),
            'written' => $written,
            'by_phase' => array_count_values(array_map(static fn (array $item): string => $item['change']->to->value, $changes)),
        ];
    }

    private function until(): CarbonImmutable
    {
        $firstLive = WorkOrderPhaseChange::query()->where('origin', WorkOrderPhaseChangeOrigin::App->value)->min('changed_at');

        return $firstLive === null ? CarbonImmutable::now() : CarbonImmutable::parse($firstLive);
    }

    /**
     * @return Collection<int, PhaseActivityEntry>
     */
    private function entries(CarbonImmutable $until): Collection
    {
        return DB::table('activity_log')
            ->where('log_name', self::WORK_ORDERS_LOG)
            ->where('subject_type', (new WorkOrder)->getMorphClass())
            ->where('created_at', '<', $until)
            ->where(static function ($query): void {
                $query->where('event', 'created')
                    ->orWhere('properties', 'like', '%"is_force_closed"%')
                    ->orWhereIn('description', [self::PEOPLE_CHANGE, self::STATUS_CHANGE]);
            })
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'subject_id', 'causer_type', 'causer_id', 'event', 'description', 'properties', 'created_at'])
            ->map(fn (object $row): ?PhaseActivityEntry => $this->toEntry($row))
            ->filter()
            ->values();
    }

    private function toEntry(object $row): ?PhaseActivityEntry
    {
        $properties = json_decode((string) $row->properties, true) ?: [];
        $old = (array) ($properties['old'] ?? []);
        $new = (array) ($properties['attributes'] ?? []);

        $kind = match (true) {
            $row->event === 'created' => PhaseActivityEntry::CREATED,
            $row->description === self::STATUS_CHANGE => PhaseActivityEntry::STATUS,
            $row->description === self::PEOPLE_CHANGE && array_key_exists(PhaseActivityEntry::SUPERVISORS, $new) => PhaseActivityEntry::SUPERVISORS,
            array_key_exists('is_force_closed', $old) && array_key_exists('is_force_closed', $new)
                && (bool) $old['is_force_closed'] !== (bool) $new['is_force_closed'] => PhaseActivityEntry::FORCE_CLOSE,
            default => null,
        };

        return $kind === null ? null : new PhaseActivityEntry(
            (int) $row->id,
            (int) $row->subject_id,
            CarbonImmutable::parse($row->created_at),
            $this->author($row),
            $kind,
            $old,
            $new,
        );
    }

    /**
     * Contract moves to "Annullato", per commessa of the contract.
     *
     * @return Collection<int, array<int, array{id: int, at: CarbonImmutable, causer: ?int}>>
     */
    private function contractCancellations(CarbonImmutable $until): Collection
    {
        $cancelledIds = ContractStatus::query()->where('system_key', StatusSystemKey::Cancelled->value)->pluck('id')->all();
        $byWorkOrder = [];

        $rows = DB::table('activity_log')
            ->where('log_name', self::CONTRACTS_LOG)
            ->where('subject_type', (new Contract)->getMorphClass())
            ->where('created_at', '<', $until)
            ->where('properties', 'like', '%"contract_status_id"%')
            ->orderBy('created_at')
            ->get(['id', 'subject_id', 'causer_type', 'causer_id', 'properties', 'created_at']);

        foreach ($rows as $row) {
            $properties = json_decode((string) $row->properties, true) ?: [];
            $to = $properties['attributes']['contract_status_id'] ?? null;

            if (! in_array($to, $cancelledIds, false) || in_array($properties['old']['contract_status_id'] ?? null, $cancelledIds, false)) {
                continue;
            }

            $quoteId = Contract::query()->whereKey($row->subject_id)->value('quote_id');
            foreach (WorkOrder::query()->where('quote_id', $quoteId)->pluck('id') as $workOrderId) {
                $byWorkOrder[$workOrderId][] = [
                    'id' => (int) $row->id,
                    'at' => CarbonImmutable::parse($row->created_at),
                    'causer' => $this->author($row),
                ];
            }
        }

        return collect($byWorkOrder);
    }

    /**
     * @param  array<int, PhaseActivityEntry>  $entries
     * @param  array<int, array{id: int, at: CarbonImmutable, causer: ?int}>  $cancellations
     * @return array<int, RecoveredPhaseChange>
     */
    private function replay(WorkOrder $workOrder, array $entries, array $cancellations): array
    {
        $timeline = new WorkOrderActivityTimeline(
            (int) $workOrder->id,
            $entries,
            $workOrder->supervisors->pluck('id')->map(intval(...))->all(),
            (bool) $workOrder->is_force_closed,
            $workOrder->work_order_workflow_status_id,
        );

        $firstEvent = collect([$entries[0]->at ?? null, $cancellations[0]['at'] ?? null])->filter()->min();

        return (new RecoveredPhaseReplayer(
            $timeline,
            $workOrder->old_id === null,
            $workOrder->work_phase,
            $this->statusGroups(),
            $this->contractReasons(),
            $firstEvent === null ? null : $this->legacyPhaseBefore((int) $workOrder->id, $firstEvent),
        ))->replay($cancellations);
    }

    /** The phase the legacy rows of the commessa reached before the moment, if any. */
    private function legacyPhaseBefore(int $workOrderId, CarbonImmutable $moment): ?WorkOrderWorkPhase
    {
        return WorkOrderPhaseChange::query()
            ->where('work_order_id', $workOrderId)
            ->whereIn('origin', [WorkOrderPhaseChangeOrigin::LegacyLog->value, WorkOrderPhaseChangeOrigin::LegacyDate->value])
            ->where('changed_at', '<', $moment)
            ->orderByDesc('changed_at')
            ->orderByDesc('id')
            ->first(['to_phase'])
            ?->to_phase;
    }

    /** The user who made the change: none for a system or API-client entry, or a user since deleted. */
    private function author(object $row): ?int
    {
        $this->userIds ??= array_fill_keys(User::query()->pluck('id')->all(), true);

        return $row->causer_type === (new User)->getMorphClass() && isset($this->userIds[(int) $row->causer_id])
            ? (int) $row->causer_id
            : null;
    }

    /**
     * @return array<int, WorkOrderStatus>
     */
    private function statusGroups(): array
    {
        return $this->statusGroups ??= WorkOrderWorkflowStatus::query()->get(['id', 'group'])
            ->mapWithKeys(static fn (WorkOrderWorkflowStatus $status): array => [$status->id => $status->group])
            ->all();
    }

    /**
     * The force-close reasons ContractWorkOrderClosure writes, in every language the app has run in.
     *
     * @return array{terminated: array<int, string>, cancelled: array<int, string>}
     */
    private function contractReasons(): array
    {
        $locales = ['it', 'en'];

        return [
            'terminated' => array_map(static fn (string $locale): string => __('work_orders.contract_closure.terminated', [], $locale), $locales),
            'cancelled' => array_map(static fn (string $locale): string => __('work_orders.contract_closure.cancelled', [], $locale), $locales),
        ];
    }

    /**
     * @param  array<int, array{work_order_id: int, change: RecoveredPhaseChange}>  $changes
     */
    private function write(array $changes): int
    {
        $now = CarbonImmutable::now();
        $written = 0;

        foreach (array_chunk($changes, self::INSERT_CHUNK) as $chunk) {
            $written += DB::table('work_order_phase_changes')->insertOrIgnore(array_map(static fn (array $item): array => [
                'work_order_id' => $item['work_order_id'],
                'from_phase' => $item['change']->from?->value,
                'to_phase' => $item['change']->to->value,
                'changed_at' => $item['change']->at,
                'changed_by' => $item['change']->causerId,
                'origin' => WorkOrderPhaseChangeOrigin::Recovered->value,
                'source_key' => $item['change']->sourceKey,
                'created_at' => $now,
                'updated_at' => $now,
            ], $chunk));
        }

        return $written;
    }
}
