<?php

namespace App\Migrations\Sources;

use App\DataObjects\WorkOrders\CreateWorkOrderData;
use App\Enums\QuoteLineType;
use App\Migrations\AbstractMigrationSource;
use App\Migrations\MigrationDependency;
use App\Migrations\MigrationImportContext;
use App\Migrations\MigrationRowOutcome;
use App\Migrations\Sources\Concerns\MapsLegacyOperationalRecord;
use App\Migrations\Sources\Concerns\MapsLegacyWorkOrderFields;
use App\Migrations\Support\ExternalApiClient;
use App\Migrations\Support\LegacyAttributeValueApplier;
use App\Migrations\Support\LegacyRecordTouchGuard;
use App\Migrations\Support\LegacyWorkOrderCostWriter;
use App\Migrations\Support\LegacyWorkOrderLinePaymentWriter;
use App\Migrations\Support\LegacyWorkOrderRealigner;
use App\Migrations\Support\LegacyWorkOrderStageWriter;
use App\Migrations\Support\QuoteLineDuplicator;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Notifications\AssignmentNotifier;
use App\Services\WorkOrders\WorkOrderPhaseChangeRecorder;
use App\Services\WorkOrderService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * `work-orders` migration source (spec 0189): the legacy `orders`, created
 * through WorkOrderService::create() under the code `COM-{legacy id}` (G-5),
 * then tagged with `old_id` and the legacy timestamps. The parent offer
 * (`quotes.old_id`) is mandatory: unresolved, the row fails.
 *
 * No task template (G-2): no stage, task or email is generated, and the
 * Responsabili and Partecipanti are not notified (spec 0351, D-6: the
 * service call runs under AssignmentNotifier::muted()). Lines (G-10) are the
 * offer's REVENUE lines matched on `quote_lines.old_id`; a line already programmed into
 * another commessa stays with it and this one gets a copy of the line on the
 * offer (QuoteLineDuplicator, user decision 2026-10-02), never reaching
 * WorkOrderLineWriter's 422. A legacy line not found on the offer, a commessa
 * without lines or a cost that cannot be written fail the row with the reason
 * (user decision 2026-10-14: nothing is dropped silently). A legacy
 * `force_close_reason` forces the close. The legacy flexible fields land in
 * the attribute values applicable to the commessa's own lines (G-20/G-21), its
 * phases become the commessa's stages (G-22), its costs the commessa's actual
 * costs (G-23) and its payment data the payment data of every line (G-24).
 * The whole row runs without activity log (G-3).
 */
class WorkOrdersSource extends AbstractMigrationSource
{
    use MapsLegacyOperationalRecord;
    use MapsLegacyWorkOrderFields;

    private const string CODE_FORMAT = 'COM-%04d';

    public const string TOUCHED_WARNING = 'Changed in qnet-2 after the import; not updated.';

    public function __construct(
        ExternalApiClient $client,
        private readonly WorkOrderService $service,
        private readonly QuoteLineDuplicator $lineDuplicator,
        private readonly LegacyAttributeValueApplier $attributeValueApplier,
        private readonly LegacyWorkOrderStageWriter $stageWriter,
        private readonly LegacyWorkOrderLinePaymentWriter $linePaymentWriter,
        private readonly LegacyWorkOrderCostWriter $costWriter,
        private readonly LegacyRecordTouchGuard $touchGuard,
        private readonly LegacyWorkOrderRealigner $realigner,
    ) {
        parent::__construct($client);
    }

    public function key(): string
    {
        return 'work-orders';
    }

    public function label(): string
    {
        return 'Work orders';
    }

    /**
     * {@inheritDoc}
     */
    public function dependencies(): array
    {
        return [
            MigrationDependency::required('quotes'),
            MigrationDependency::optional('users'),
            MigrationDependency::optional('product-category-attributes'),
        ];
    }

    public function supportsUpdateExisting(): bool
    {
        return true;
    }

    public function endpoint(): string
    {
        return 'work-orders';
    }

    /**
     * @return array<int, array{id: string, label: string, type: string}>
     */
    protected function nativeColumns(): array
    {
        return [
            ['id' => 'id', 'label' => 'ID', 'type' => 'number'],
            ['id' => 'quote_id', 'label' => 'Quote (external id)', 'type' => 'number'],
            ['id' => 'title', 'label' => 'Title', 'type' => 'string'],
            ['id' => 'type', 'label' => 'Type', 'type' => 'string'],
            ['id' => 'start_date', 'label' => 'Start date', 'type' => 'date'],
            ['id' => 'status_label', 'label' => 'Status', 'type' => 'string'],
            ['id' => 'force_close_reason', 'label' => 'Force-close reason', 'type' => 'string'],
            ['id' => 'quote_line_ids', 'label' => 'Quote lines (external ids)', 'type' => 'string'],
            ['id' => 'supervisor_user_ids', 'label' => 'Supervisors (external ids)', 'type' => 'string'],
            ['id' => 'stages', 'label' => 'Stages', 'type' => 'number'],
            ['id' => 'costs', 'label' => 'Costs', 'type' => 'number'],
            ['id' => 'created_at', 'label' => 'Created at', 'type' => 'date'],
        ];
    }

    protected function externalId(array $record): int|string|null
    {
        return $record['id'] ?? null;
    }

    /**
     * @param  array<string, mixed>  $record
     * @return array<string, string|int|bool|null>
     */
    protected function mapNativeRow(array $record): array
    {
        return $this->legacyPreviewCells($record);
    }

    protected function processRow(MigrationImportContext $context, array $record): MigrationRowOutcome
    {
        $externalId = $this->externalId($record);

        if ($externalId === null) {
            throw new RuntimeException('External id is required.');
        }

        if ($this->existsByOldId(WorkOrder::class, $externalId)) {
            return $this->updatesExisting($context)
                ? $this->realignExisting($externalId, $record)
                : MigrationRowOutcome::skipped();
        }

        return activity()->withoutLogs(fn (): MigrationRowOutcome => $this->importRecord($externalId, $record));
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function importRecord(int|string $externalId, array $record): MigrationRowOutcome
    {
        $warnings = [];

        // Step 1: the mandatory parent offer, people and lines; none may be dropped.
        $quoteId = $this->resolveQuote($record['quote_id'] ?? null);
        $this->assertUsersMigrated($record['supervisor_user_ids'] ?? [], 'Supervisor');
        $this->assertUsersMigrated($record['participant_user_ids'] ?? [], 'Participant');
        $lineIdsByOldId = $this->legacyQuoteLineIds($quoteId, $record['quote_line_ids'] ?? [], $warnings);

        if ($lineIdsByOldId === []) {
            throw new RuntimeException('The work order has no quote line in the legacy; it is not imported.');
        }

        // Step 2: create through the domain service, without task template (G-2) and without
        // phase history: the legacy dates arrive from the phase recovery (spec 0459, D-3).
        $data = $this->buildData($externalId, $quoteId, array_values($lineIdsByOldId), $record, $warnings);
        $workOrder = WorkOrderPhaseChangeRecorder::muted(
            fn (): WorkOrder => AssignmentNotifier::muted(fn (): WorkOrder => $this->service->create($data)),
        );

        // Step 3: the legacy phases, flexible fields, payment data and costs (G-20..G-24).
        $this->stageWriter->write($workOrder, (array) ($record['stages'] ?? []), $warnings);
        $this->attributeValueApplier->applyToWorkOrder($workOrder, (array) ($record['attribute_values'] ?? []), $warnings);
        $this->linePaymentWriter->write($workOrder, $record, $warnings);
        $this->costWriter->write($workOrder, (array) ($record['costs'] ?? []), $lineIdsByOldId, $warnings);

        // Step 4: old_id, the attribute values, the working phase and the legacy timestamps in one quiet save.
        $this->finalizeLegacyRecord($workOrder, $externalId, $record, $this->legacyWorkPhase($record, $warnings));

        return MigrationRowOutcome::created($warnings, $workOrder);
    }

    /**
     * Spec 0372: realigns an imported commessa with the legacy, quietly and
     * muted. Touched in qnet-2 -> skipped with a warning; nothing different
     * -> skipped without warnings (D-8).
     *
     * @param  array<string, mixed>  $record
     */
    private function realignExisting(int|string $externalId, array $record): MigrationRowOutcome
    {
        $workOrder = WorkOrder::query()->where('old_id', $externalId)->firstOrFail();

        // Step 1: a commessa worked on in qnet-2 is left as it is.
        if ($this->touchGuard->isWorkOrderTouched($workOrder)) {
            return MigrationRowOutcome::skipped([self::TOUCHED_WARNING]);
        }

        // Step 2: no person may be dropped silently (D-12).
        $this->assertUsersMigrated($record['supervisor_user_ids'] ?? [], 'Supervisor');
        $this->assertUsersMigrated($record['participant_user_ids'] ?? [], 'Participant');

        // Step 3: the mapped legacy values, written only where different.
        $warnings = [];
        $forceCloseReason = $this->blankToNull($record['force_close_reason'] ?? null);
        $values = [
            'title' => $this->legacyTitle($record['title'] ?? null, $warnings),
            'start_date' => $this->startDate($record['start_date'] ?? null),
            'callback_date' => $this->legacyTimestamp($record['callback_date'] ?? null)?->toDateString(),
            'assignment_date' => $this->legacyTimestamp($record['assignment_date'] ?? null)?->toDateString(),
            'description' => $this->blankToNull($record['description'] ?? null),
            'force_close_reason' => $forceCloseReason,
            'supervisor_ids' => $this->remapLegacyIds(User::class, $record['supervisor_user_ids'] ?? [], 'supervisor_user_ids', $warnings),
            'participant_slots' => $this->legacyManagerSlots($record['participant_user_ids'] ?? [], $warnings, 'participant_user_ids'),
            'work_phase_attributes' => $this->legacyWorkPhase($record, $warnings),
        ];
        $updatedAt = $this->legacyTimestamp($record['updated_at'] ?? null) ?? $this->legacyTimestamp($record['created_at'] ?? null);

        $changed = AssignmentNotifier::muted(function () use ($workOrder, $values, $record, $updatedAt, &$warnings): bool {
            return activity()->withoutLogs(function () use ($workOrder, $values, $record, $updatedAt, &$warnings): bool {
                return $this->realigner->handle($workOrder, $values, $record, $updatedAt, $warnings);
            });
        });

        // Step 4: mapping warnings only together with a write, so an identical row is no
        // noise; a stage the legacy no longer sends is a conflict and is always reported (D-10).
        return $changed
            ? MigrationRowOutcome::updated($warnings)
            : MigrationRowOutcome::skipped(LegacyWorkOrderStageWriter::keptStageWarnings($warnings));
    }

    private function resolveQuote(mixed $externalQuoteId): int
    {
        $quoteId = ($externalQuoteId === null || $externalQuoteId === '')
            ? null
            : $this->resolveOldId(Quote::class, $externalQuoteId);

        if ($quoteId === null) {
            throw new RuntimeException("Unresolved quote_id (legacy id {$externalQuoteId}); migrate quotes first.");
        }

        return $quoteId;
    }

    /**
     * @param  array<int, int>  $quoteLineIds
     * @param  array<string, mixed>  $record
     * @param  array<int, string>  $warnings
     */
    private function buildData(int|string $externalId, int $quoteId, array $quoteLineIds, array $record, array &$warnings): CreateWorkOrderData
    {
        $forceCloseReason = $this->blankToNull($record['force_close_reason'] ?? null);

        return new CreateWorkOrderData(
            code: $this->legacyCode($externalId, $warnings),
            quoteId: $quoteId,
            title: $this->legacyTitle($record['title'] ?? null, $warnings),
            type: $this->legacyType($record['type'] ?? null, $warnings),
            startDate: $this->startDate($record['start_date'] ?? null),
            callbackDate: $this->legacyTimestamp($record['callback_date'] ?? null)?->toDateString(),
            description: $this->blankToNull($record['description'] ?? null),
            isForceClosed: $forceCloseReason !== null,
            forceCloseReason: $forceCloseReason,
            quoteLineIds: $quoteLineIds,
            supervisorIds: $this->remapLegacyIds(User::class, $record['supervisor_user_ids'] ?? [], 'supervisor_user_ids', $warnings),
            participantSlots: $this->legacyManagerSlots($record['participant_user_ids'] ?? [], $warnings, 'participant_user_ids'),
            assignmentDate: $this->legacyTimestamp($record['assignment_date'] ?? null)?->toDateString(),
        );
    }

    /**
     * A supervisor or participant that is not migrated (deleted in the legacy
     * included, G-27) fails the commessa; a commessa without any is imported.
     *
     * @throws RuntimeException
     */
    private function assertUsersMigrated(mixed $legacyUserIds, string $role): void
    {
        foreach (array_unique(array_map(intval(...), (array) ($legacyUserIds ?? []))) as $legacyUserId) {
            if ($this->resolveOldId(User::class, $legacyUserId) === null) {
                throw new RuntimeException("{$role} (legacy user id {$legacyUserId}) not migrated; the work order is not imported.");
            }
        }
    }

    /**
     * `COM-{legacy id}` (G-5); already taken -> the service's next sequential
     * code, with a warning.
     *
     * @param  array<int, string>  $warnings
     */
    private function legacyCode(int|string $externalId, array &$warnings): ?string
    {
        $code = sprintf(self::CODE_FORMAT, (int) $externalId);

        if (! WorkOrder::query()->where('code', $code)->exists()) {
            return $code;
        }

        $warnings[] = "Code {$code} already taken; a sequential code was generated.";

        return null;
    }

    /**
     * The offer's REVENUE lines matching the legacy line ids (G-10). A line
     * already programmed into another commessa stays there ("una riga, una
     * sola Commessa"): this commessa gets a copy of it on the offer instead,
     * with a warning (the offer total grows by the copy).
     *
     * @param  array<int, string>  $warnings
     * @return array<int, int> legacy line id => the commessa's line id
     */
    private function legacyQuoteLineIds(int $quoteId, mixed $externalLineIds, array &$warnings): array
    {
        $externalLineIds = array_values(array_unique(array_map(intval(...), (array) ($externalLineIds ?? []))));

        if ($externalLineIds === []) {
            return [];
        }

        $lineIdsByOldId = QuoteLine::query()
            ->where('quote_id', $quoteId)
            ->where('line_type', QuoteLineType::Revenue)
            ->whereIn('old_id', $externalLineIds)
            ->pluck('id', 'old_id');

        foreach (array_diff($externalLineIds, $lineIdsByOldId->keys()->all()) as $missing) {
            throw new RuntimeException("Quote line (legacy id {$missing}) not imported on this offer; the work order is not imported.");
        }

        $programmed = DB::table('quote_line_work_order')
            ->whereIn('quote_line_id', $lineIdsByOldId->values())
            ->where('renewal_number', 0)
            ->pluck('quote_line_id')
            ->map(intval(...))
            ->all();

        $lineIds = [];

        foreach ($lineIdsByOldId as $oldId => $lineId) {
            if (! in_array($lineId, $programmed, true)) {
                $lineIds[$oldId] = $lineId;

                continue;
            }

            $copy = $this->lineDuplicator->duplicate(QuoteLine::query()->with('commissions', 'quote')->findOrFail($lineId));
            $lineIds[$oldId] = $copy->id;
            $warnings[] = "Quote line (legacy id {$oldId}) already belongs to another work order; duplicated on the offer (+{$copy->net_amount} net).";
        }

        return $lineIds;
    }
}
