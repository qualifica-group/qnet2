<?php

declare(strict_types=1);

namespace App\Services\WorkOrders;

use App\Models\WorkOrder;
use App\Services\Notifications\AssignmentNotifier;
use Illuminate\Support\Carbon;

/**
 * Sets the "Data di assegnazione" of a commessa to today when a Responsabile
 * is added to it (task 428419), as the legacy did on every new technician.
 * Since spec 0438 it is the commessa's own `assignment_date`, on every
 * commessa whatever its categories.
 */
final class WorkOrderAssignmentDateStamper
{
    /**
     * @param  array<int, int>  $addedSupervisorIds  the Responsabili this save just added
     * @param  string|null  $dateBefore  the assignment date before this save (Y-m-d)
     */
    public function stamp(WorkOrder $workOrder, array $addedSupervisorIds, ?string $dateBefore): void
    {
        // Step 1: only a real assignment; a system write (legacy migration) keeps its own values
        if ($addedSupervisorIds === [] || AssignmentNotifier::isMuted()) {
            return;
        }

        // Step 2: a date changed by hand in the same save stays
        if ($workOrder->assignment_date?->toDateString() !== $dateBefore) {
            return;
        }

        // Step 3: the office's day, not the UTC one of the application clock
        $workOrder->assignment_date = Carbon::now(config('work-orders.assignment_date_timezone'))->toDateString();
        $workOrder->save();
    }
}
