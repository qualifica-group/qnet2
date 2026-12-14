<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\PhaseRecovery;

use App\Enums\WorkOrderPhaseChangeOrigin;
use App\Enums\WorkOrderWorkPhase;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderLinePayment;
use App\Models\WorkOrderStage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Writes the legacy phase history of one migrated commessa (spec 0459, D-8/D-10). The legacy
 * (`GET migration/work-order-phase-changes`) sends the changes already built
 * (`{ id, changes: [{ source_key, from_phase, to_phase, changed_at, causer_old_id, origin }],
 * skipped: [reason] }`); each change is written insert-or-ignore on its `source_key`, so a
 * second run writes nothing.
 *
 * qnet-2 rules only: a change at or after the last work-order migration is dropped (it never
 * reached qnet-2), and so is one at or after the commessa's first qnet-2 activity (from there
 * the commessa was no longer realigned and its history is qnet-2's, D-10); an invalid phase,
 * origin or date is reported, never repaired. The legacy's own reasons for a
 * change it could not date are returned as warnings.
 */
final class LegacyPhaseChangeImporter
{
    private const array LEGACY_ORIGINS = [WorkOrderPhaseChangeOrigin::LegacyLog, WorkOrderPhaseChangeOrigin::LegacyDate];

    /**
     * @param  array<string, mixed>  $record  one item of the legacy endpoint
     * @param  CarbonImmutable|null  $migratedUntil  the end of the last work-order migration, null without one
     * @return array{written: int, warnings: list<string>}
     */
    public function import(int $workOrderId, array $record, ?CarbonImmutable $migratedUntil): array
    {
        $externalId = $record['id'] ?? '?';

        // Step 1: the legacy's own reasons
        $warnings = array_values(array_map(static fn (mixed $reason): string => "Commessa legacy {$externalId}: ".$reason, (array) ($record['skipped'] ?? [])));

        // Step 2: each change through the qnet-2 rules
        $touchedAt = collect([$this->firstQnet2Activity($workOrderId), $migratedUntil])->filter()->min();
        $rows = [];
        foreach ((array) ($record['changes'] ?? []) as $change) {
            $row = $this->toRow($workOrderId, (array) $change, $touchedAt, $externalId, $warnings);

            if ($row !== null) {
                $rows[] = $row;
            }
        }

        // Step 3: write, idempotent on source_key
        $written = $rows === [] ? 0 : DB::table('work_order_phase_changes')->insertOrIgnore($rows);

        return ['written' => $written, 'warnings' => $warnings];
    }

    /**
     * @param  array<string, mixed>  $change
     * @param  array<int, string>  $warnings
     * @return array<string, mixed>|null
     */
    private function toRow(int $workOrderId, array $change, ?CarbonImmutable $touchedAt, mixed $externalId, array &$warnings): ?array
    {
        $key = (string) ($change['source_key'] ?? '');
        $from = $change['from_phase'] === null ? null : WorkOrderWorkPhase::tryFrom((string) $change['from_phase']);
        $to = WorkOrderWorkPhase::tryFrom((string) ($change['to_phase'] ?? ''));
        $origin = WorkOrderPhaseChangeOrigin::tryFrom((string) ($change['origin'] ?? ''));
        $at = $this->parseDateTime($change['changed_at'] ?? null);

        if ($key === '' || $to === null || ($change['from_phase'] !== null && $from === null) || ! in_array($origin, self::LEGACY_ORIGINS, true) || $at === null) {
            $warnings[] = "Commessa legacy {$externalId}: cambio '{$key}' con stato, provenienza o data non validi.";

            return null;
        }

        // D-10: from the last migration or the first qnet-2 activity on, the legacy did not reach qnet-2.
        if ($touchedAt !== null && $at->greaterThanOrEqualTo($touchedAt)) {
            return null;
        }

        $now = CarbonImmutable::now();

        return [
            'work_order_id' => $workOrderId,
            'from_phase' => $from?->value,
            'to_phase' => $to->value,
            'changed_at' => $at,
            'changed_by' => $this->userId($change['causer_old_id'] ?? null),
            'origin' => $origin->value,
            'source_key' => $key,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    /** The first qnet-2 activity on the commessa, its stages or its line payments (LegacyRecordTouchGuard's scope). */
    private function firstQnet2Activity(int $workOrderId): ?CarbonImmutable
    {
        $subjects = [
            [(new WorkOrder)->getMorphClass(), [$workOrderId]],
            [(new WorkOrderStage)->getMorphClass(), WorkOrderStage::query()->where('work_order_id', $workOrderId)->pluck('id')->all()],
            [(new WorkOrderLinePayment)->getMorphClass(), WorkOrderLinePayment::query()->where('work_order_id', $workOrderId)->pluck('id')->all()],
        ];

        $first = DB::table('activity_log')->where(static function ($query) use ($subjects): void {
            foreach ($subjects as [$type, $ids]) {
                if ($ids !== []) {
                    $query->orWhere(static fn ($subject) => $subject->where('subject_type', $type)->whereIn('subject_id', $ids));
                }
            }
        })->min('created_at');

        return $first === null ? null : CarbonImmutable::parse($first);
    }

    private function userId(mixed $oldId): ?int
    {
        if ($oldId === null) {
            return null;
        }

        $id = User::query()->where('old_id', (int) $oldId)->value('id');

        return $id === null ? null : (int) $id;
    }

    private function parseDateTime(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value)) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $value);
        } catch (Throwable) {
            return null;
        }

        return $date !== false && $date->format('Y-m-d H:i:s') === $value ? $date : null;
    }
}
