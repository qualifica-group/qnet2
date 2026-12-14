<?php

declare(strict_types=1);

namespace App\Services\WorkOrders;

use App\Enums\WorkOrderStatus;
use App\Enums\WorkOrderWorkPhase;
use App\Models\Contract;
use App\Models\WorkOrder;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Moves the working phase of a commessa (spec 0395) with the rules of the
 * legacy `orders.status`: born to plan, in progress once a Responsabile is
 * added, completed or cancelled by a forced closure; a contract cancels all
 * its commesse or terminates the open ones, reversibly. Independent from
 * "Stato lavorazione", like in the legacy. Every real move lands in the phase
 * history (spec 0459, WorkOrderPhaseChangeRecorder).
 */
final class WorkOrderWorkPhaseTracker
{
    private const string PHASE = 'work_phase';

    private const string PREVIOUS_PHASE = 'work_phase_before_termination';

    /** The phases a contract termination interrupts (legacy statuses 1 and 2). */
    private const array OPEN_PHASES = [WorkOrderWorkPhase::ToPlan, WorkOrderWorkPhase::InProgress];

    public function __construct(private readonly WorkOrderPhaseChangeRecorder $recorder) {}

    /** A new commessa enters the history at its starting phase (spec 0459, D-3). */
    public function begin(WorkOrder $workOrder): void
    {
        $this->recorder->born($workOrder);
    }

    /**
     * After a create or update of WorkOrderService, once the Responsabili are synced.
     *
     * @param  array<int, int>  $addedSupervisorIds  the Responsabili this save just added
     */
    public function follow(WorkOrder $workOrder, bool $wasForceClosed, array $addedSupervisorIds): void
    {
        $before = $workOrder->work_phase;

        // Step 1: a forced closure or a reopening decides the phase
        if (! $wasForceClosed && $workOrder->is_force_closed) {
            $workOrder->work_phase = $this->closingPhase($workOrder);
        } elseif ($wasForceClosed && ! $workOrder->is_force_closed) {
            $workOrder->work_phase = $workOrder->supervisors()->exists() ? WorkOrderWorkPhase::InProgress : WorkOrderWorkPhase::ToPlan;
            $workOrder->work_phase_before_termination = null;
        } elseif ($addedSupervisorIds !== [] && $workOrder->work_phase === WorkOrderWorkPhase::ToPlan) {
            // Step 2: otherwise a new Responsabile starts the work (legacy AddTecnico)
            $workOrder->work_phase = WorkOrderWorkPhase::InProgress;
        }

        // Step 3: persist only a real change, and record the phase move
        if ($workOrder->isDirty([self::PHASE, self::PREVIOUS_PHASE])) {
            $workOrder->save();
        }

        $this->recorder->record($workOrder, $before, $workOrder->work_phase);
    }

    /** "Annullato": every commessa of the contract, whatever its phase (legacy ConfirmDelete). */
    public function cancelContract(Contract $contract): void
    {
        $changes = $this->changesOf($this->ofContract($contract), static fn (): string => WorkOrderWorkPhase::Cancelled->value);

        $this->ofContract($contract)->update([
            self::PHASE => WorkOrderWorkPhase::Cancelled->value,
            self::PREVIOUS_PHASE => null,
        ]);

        $this->recorder->recordMany($changes);
    }

    /** "Disdetto": only the open commesse, remembering their phase (legacy DisdettaCommesseService::applica). */
    public function terminateContract(Contract $contract): void
    {
        $open = fn (): Builder => $this->ofContract($contract)->whereIn(self::PHASE, array_column(self::OPEN_PHASES, 'value'));
        $changes = $this->changesOf($open(), static fn (): string => WorkOrderWorkPhase::Terminated->value);

        // The previous phase is assigned first: MySQL evaluates SET left to right.
        $open()->update([
            self::PREVIOUS_PHASE => DB::raw(self::PHASE),
            self::PHASE => WorkOrderWorkPhase::Terminated->value,
        ]);

        $this->recorder->recordMany($changes);
    }

    /** Contract reopened: the terminated commesse return to their phase (legacy DisdettaCommesseService::revoca). */
    public function restoreContract(Contract $contract): void
    {
        $terminated = fn (): Builder => $this->ofContract($contract)->where(self::PHASE, WorkOrderWorkPhase::Terminated->value);
        $changes = $this->changesOf(
            $terminated(),
            static fn (WorkOrder $workOrder): string => ($workOrder->work_phase_before_termination ?? WorkOrderWorkPhase::ToPlan)->value,
        );

        $terminated()->update([
            self::PHASE => DB::raw('COALESCE('.self::PREVIOUS_PHASE.", '".WorkOrderWorkPhase::ToPlan->value."')"),
            self::PREVIOUS_PHASE => null,
        ]);

        $this->recorder->recordMany($changes);
    }

    /** A positive closing status completes the work; a negative one cancels it. */
    private function closingPhase(WorkOrder $workOrder): WorkOrderWorkPhase
    {
        return $workOrder->workOrderWorkflowStatus()->value('group') === WorkOrderStatus::Completed
            ? WorkOrderWorkPhase::Completed
            : WorkOrderWorkPhase::Cancelled;
    }

    /**
     * The history rows of a bulk move, read before the update overwrites the phase.
     *
     * @param  Builder<WorkOrder>  $query
     * @param  Closure(WorkOrder): string  $destination
     * @return array<int, array{work_order_id: int, from: ?string, to: string}>
     */
    private function changesOf(Builder $query, Closure $destination): array
    {
        return $query->get(['id', self::PHASE, self::PREVIOUS_PHASE])
            ->map(static fn (WorkOrder $workOrder): array => [
                'work_order_id' => (int) $workOrder->id,
                'from' => $workOrder->work_phase?->value,
                'to' => $destination($workOrder),
            ])
            ->all();
    }

    /**
     * @return Builder<WorkOrder>
     */
    private function ofContract(Contract $contract): Builder
    {
        return WorkOrder::query()->where('quote_id', $contract->quote_id);
    }
}
