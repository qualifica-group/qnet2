<?php

declare(strict_types=1);

namespace App\Services\QuoteWorkflows;

use App\Enums\WorkflowStatusGroup;
use App\Enums\WorkflowStatusSystemKey;
use App\Models\QuoteWorkflowStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * `quote_workflow_statuses` write-side, SCOPED per set (a workflow's own
 * `quote_workflow_id`, or the GLOBAL default set when null) — modeled on
 * App\Services\Statuses\SystemStatusGuard + App\Services\Statuses\
 * StatusOrderManager (spec 0039/0043), NOT reused directly: those two are
 * hardcoded to the PipelineStatus shape (a single global set,
 * StatusSystemKey::New tail-anchoring), whereas every QuoteWorkflowStatus set
 * independently pins its OWN system rows — the initial 'open' row plus the
 * two terminal closed-outcome rows 'closed_won'/'closed_lost' (AC-004/
 * AC-005). Those three are the whole set of system rows: "Validato" is a
 * plain `group` value carried by ordinary custom rows (user directive
 * 2026-08-07), not a system key.
 *
 * `quote_workflow_id`/`system_key` are DELIBERATELY absent from
 * QuoteWorkflowStatus's #[Fillable] (never mass-assignable from a request),
 * so every write here that touches either goes through forceFill()/
 * forceCreate() — the request-payload fields (name/color/group) remain on
 * the normal, guarded fill() path.
 *
 * Spec 0404 part A: a custom row carries its system status link
 * (`quote_system_status_id`, its `group` follows); a system row stays linked
 * to the system status with its own key (QuoteWorkflowStatus saving hook).
 */
final class WorkflowStatusWriter
{
    private const int STEP = 10;

    public function __construct(
        private readonly QuoteWorkflowStatusUsageGuard $statusUsageGuard,
    ) {}

    /**
     * Creates a brand-new set (AC-004): the pinned 'open' row (sort_order 0),
     * every $customStatuses row in submission order (STEP apart), then the
     * pinned tail rows 'closed_won'/'closed_lost' (always last, in that
     * order). $openOverride/$closedWonOverride/$closedLostOverride seed the
     * pinned rows' descriptive fields when the client filled them up front;
     * null falls back to the default label.
     *
     * @param  array<int, array{name: string, description: ?string, color: ?string, group?: ?string, quote_system_status_id?: ?int, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}>  $customStatuses
     * @param  array{name: string, description: ?string, color: ?string, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}|null  $openOverride
     * @param  array{name: string, description: ?string, color: ?string, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}|null  $closedWonOverride
     * @param  array{name: string, description: ?string, color: ?string, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}|null  $closedLostOverride
     */
    public function createWithCustoms(
        ?int $workflowId,
        array $customStatuses,
        ?array $openOverride = null,
        ?array $closedWonOverride = null,
        ?array $closedLostOverride = null,
    ): void {
        $this->forceCreateSystemRow($workflowId, WorkflowStatusSystemKey::Open, 0, $openOverride);

        $sortOrder = self::STEP;

        foreach ($customStatuses as $status) {
            $this->forceCreateCustomRow($workflowId, $status, $sortOrder);
            $sortOrder += self::STEP;
        }

        $tailOverrides = [
            WorkflowStatusSystemKey::ClosedWon->value => $closedWonOverride,
            WorkflowStatusSystemKey::ClosedLost->value => $closedLostOverride,
        ];

        foreach (WorkflowStatusSystemKey::tailKeys() as $key) {
            $this->forceCreateSystemRow($workflowId, $key, $sortOrder, $tailOverrides[$key->value]);
            $sortOrder += self::STEP;
        }
    }

    /**
     * Authoritative sync of $set's CUSTOM rows (id present = update, absent =
     * new; existing customs not included = deleted), resequencing sort_order
     * so 'open' stays first and the pinned tail rows 'closed_won'/
     * 'closed_lost' stay last. A submitted row whose
     * `id` matches an existing SYSTEM row is routed to
     * assertMutableSystemRow() instead (everything but `group`, spec 0047
     * data contract) and never counted as a custom / never deleted.
     *
     * @param  array<int, array{id: ?int, name: string, description: ?string, color: ?string, group?: ?string, quote_system_status_id?: ?int, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}>  $statusRows
     */
    public function syncCustoms(?int $workflowId, array $statusRows): void
    {
        DB::transaction(function () use ($workflowId, $statusRows): void {
            // Step 1: the set as it stands.
            $existing = QuoteWorkflowStatus::query()
                ->where('quote_workflow_id', $workflowId)
                ->get()
                ->keyBy('id');

            // Step 2: the payload splits into system updates + custom sync.
            [$systemRows, $customRows] = $this->partitionSubmitted($statusRows, $existing);

            $this->applySystemUpdates($systemRows, $existing);
            $orderedCustomIds = $this->applyCustomSync($workflowId, $customRows, $existing);
            $this->resequence($workflowId, $orderedCustomIds);
        });
    }

    /**
     * Appends one custom row to $set, after its existing customs and before
     * the pinned tail rows 'closed_won'/'closed_lost'.
     */
    public function appendCustom(?int $workflowId, string $name, WorkflowStatusGroup $group): QuoteWorkflowStatus
    {
        return DB::transaction(function () use ($workflowId, $name, $group): QuoteWorkflowStatus {
            $customIds = QuoteWorkflowStatus::query()
                ->where('quote_workflow_id', $workflowId)
                ->whereNull('system_key')
                ->orderBy('sort_order')
                ->pluck('id')
                ->all();

            $created = QuoteWorkflowStatus::query()->forceCreate([
                'quote_workflow_id' => $workflowId,
                'name' => $name,
                'description' => null,
                'color' => null,
                'sort_order' => 0,
                'system_key' => null,
                'group' => $group,
                'requires_note' => false,
            ]);

            $this->resequence($workflowId, [...$customIds, $created->id]);

            return $created->fresh();
        });
    }

    /**
     * A system row accepts every descriptive change (name, description,
     * color, requires_note) but never a `group` one (spec 0047 data
     * contract): rejects, with a 422, any submission whose `group` differs
     * from what is currently persisted.
     *
     * @param  array{id: ?int, name: string, description: ?string, color: ?string, group?: ?string, quote_system_status_id?: ?int, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}  $submitted
     */
    public function assertMutableSystemRow(QuoteWorkflowStatus $status, array $submitted): void
    {
        $group = $submitted['group'] ?? null;

        if ($group !== null && $group !== $status->group->value) {
            abort(422, "The '{$status->name}' status is a system status: its group cannot change.");
        }
    }

    /**
     * The purely DESCRIPTIVE attributes every row (system or custom) accepts:
     * name, description, color, the `requires_note` marker, the
     * `creates_contract` flag (spec 0457) and the `notify` email (spec 0419) — everything
     * but `group`, which a system row may never change.
     *
     * @param  array{name: string, description: ?string, color: ?string, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}  $row
     * @return array<string, mixed>
     */
    private function descriptiveAttributes(array $row): array
    {
        return [
            'name' => $row['name'],
            'description' => $row['description'],
            'color' => $row['color'],
            'requires_note' => $row['requires_note'],
            // Spec 0457: absent (seeders, older callers) = opens the contract.
            'creates_contract' => $row['creates_contract'] ?? true,
            // Spec 0419: absent (seeders, older callers) = no notification.
            'notify' => $row['notify'] ?? null,
        ];
    }

    /**
     * Spec 0404 part A: the submitted system status link wins; a bare `group`
     * (older clients, imports) is left to the model's saving hook, which links
     * the first system status with that behavior.
     *
     * @param  array{group?: ?string, quote_system_status_id?: ?int}  $row
     * @return array<string, mixed>
     */
    private function linkAttributes(array $row): array
    {
        $systemStatusId = $row['quote_system_status_id'] ?? null;

        return $systemStatusId !== null
            ? ['quote_system_status_id' => $systemStatusId]
            : ['group' => $row['group'] ?? null];
    }

    /**
     * @param  array{name: string, description: ?string, color: ?string, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}|null  $override  client-supplied descriptive seed for this pinned row
     */
    private function forceCreateSystemRow(?int $workflowId, WorkflowStatusSystemKey $key, int $sortOrder, ?array $override = null): void
    {
        [$defaultName, $group] = match ($key) {
            WorkflowStatusSystemKey::Open => ['Aperta', WorkflowStatusGroup::Open],
            WorkflowStatusSystemKey::ClosedWon => ['Chiusa positiva', WorkflowStatusGroup::ClosedWon],
            WorkflowStatusSystemKey::ClosedLost => ['Chiusa negativa', WorkflowStatusGroup::ClosedLost],
        };

        QuoteWorkflowStatus::query()->forceCreate([
            'quote_workflow_id' => $workflowId,
            'name' => $override['name'] ?? $defaultName,
            'description' => $override['description'] ?? null,
            'color' => $override['color'] ?? null,
            'sort_order' => $sortOrder,
            'system_key' => $key->value,
            'group' => $group,
            'requires_note' => $override['requires_note'] ?? false,
            'creates_contract' => $override['creates_contract'] ?? true,
            'notify' => $override['notify'] ?? null,
        ]);
    }

    /**
     * @param  array{name: string, description: ?string, color: ?string, group?: ?string, quote_system_status_id?: ?int, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}  $status
     */
    private function forceCreateCustomRow(?int $workflowId, array $status, int $sortOrder): void
    {
        QuoteWorkflowStatus::query()->forceCreate([
            'quote_workflow_id' => $workflowId,
            'name' => $status['name'],
            'description' => $status['description'],
            'color' => $status['color'],
            'sort_order' => $sortOrder,
            'system_key' => null,
            ...$this->linkAttributes($status),
            'requires_note' => $status['requires_note'],
            'creates_contract' => $status['creates_contract'] ?? true,
            'notify' => $status['notify'] ?? null,
        ]);
    }

    /**
     * Splits $statusRows into [systemRows, customRows] by whether a
     * submitted `id` resolves to an existing SYSTEM row in $existing.
     *
     * @param  array<int, array{id: ?int, name: string, description: ?string, color: ?string, group?: ?string, quote_system_status_id?: ?int, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}>  $statusRows
     * @param  Collection<int, QuoteWorkflowStatus>  $existing
     * @return array{0: array<int, array{id: ?int, name: string, description: ?string, color: ?string, group?: ?string, quote_system_status_id?: ?int, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}>, 1: array<int, array{id: ?int, name: string, description: ?string, color: ?string, group?: ?string, quote_system_status_id?: ?int, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}>}
     */
    private function partitionSubmitted(array $statusRows, Collection $existing): array
    {
        $systemRows = [];
        $customRows = [];

        foreach ($statusRows as $row) {
            $existingRow = $row['id'] !== null ? $existing->get($row['id']) : null;

            if ($existingRow !== null && $existingRow->isSystem()) {
                $systemRows[] = $row;
            } else {
                $customRows[] = $row;
            }
        }

        return [$systemRows, $customRows];
    }

    /**
     * @param  array<int, array{id: ?int, name: string, description: ?string, color: ?string, group?: ?string, quote_system_status_id?: ?int, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}>  $systemRows
     * @param  Collection<int, QuoteWorkflowStatus>  $existing
     */
    private function applySystemUpdates(array $systemRows, Collection $existing): void
    {
        foreach ($systemRows as $row) {
            /** @var QuoteWorkflowStatus $status */
            $status = $existing->get($row['id']);

            $this->assertMutableSystemRow($status, $row);

            $status->fill($this->descriptiveAttributes($row))->save();
        }
    }

    /**
     * Updates/creates every submitted custom row (in submission order),
     * deletes the customs left out, and returns the kept ids IN ORDER — the
     * sequence resequence() places between 'open' and 'closed'.
     *
     * @param  array<int, array{id: ?int, name: string, description: ?string, color: ?string, group?: ?string, quote_system_status_id?: ?int, requires_note: bool, creates_contract?: bool, notify?: ?array<string, mixed>}>  $customRows
     * @param  Collection<int, QuoteWorkflowStatus>  $existing
     * @return array<int, int>
     */
    private function applyCustomSync(?int $workflowId, array $customRows, Collection $existing): array
    {
        $keptIds = [];

        foreach ($customRows as $row) {
            if ($row['id'] === null) {
                $created = QuoteWorkflowStatus::query()->forceCreate([
                    'quote_workflow_id' => $workflowId,
                    ...$this->descriptiveAttributes($row),
                    'sort_order' => 0,
                    'system_key' => null,
                    ...$this->linkAttributes($row),
                ]);

                $keptIds[] = $created->id;

                continue;
            }

            $status = $existing->get($row['id']);

            if ($status === null || $status->isSystem()) {
                abort(422, "Unknown custom status id [{$row['id']}] for this workflow.");
            }

            $status->fill([...$this->descriptiveAttributes($row), ...$this->linkAttributes($row)])->save();
            $keptIds[] = $status->id;
        }

        $removed = $existing->filter(static fn (QuoteWorkflowStatus $status): bool => ! $status->isSystem() && ! in_array($status->id, $keptIds, true));

        $this->statusUsageGuard->assertUnused($removed);
        $removed->each(static fn (QuoteWorkflowStatus $status) => $status->delete());

        return $keptIds;
    }

    /**
     * @param  array<int, int>  $orderedCustomIds
     */
    private function resequence(?int $workflowId, array $orderedCustomIds): void
    {
        QuoteWorkflowStatus::query()
            ->where('quote_workflow_id', $workflowId)
            ->where('system_key', WorkflowStatusSystemKey::Open->value)
            ->update(['sort_order' => 0]);

        $sortOrder = self::STEP;

        foreach ($orderedCustomIds as $id) {
            QuoteWorkflowStatus::query()->where('id', $id)->update(['sort_order' => $sortOrder]);
            $sortOrder += self::STEP;
        }

        foreach (WorkflowStatusSystemKey::tailKeys() as $key) {
            QuoteWorkflowStatus::query()
                ->where('quote_workflow_id', $workflowId)
                ->where('system_key', $key->value)
                ->update(['sort_order' => $sortOrder]);

            $sortOrder += self::STEP;
        }
    }
}
