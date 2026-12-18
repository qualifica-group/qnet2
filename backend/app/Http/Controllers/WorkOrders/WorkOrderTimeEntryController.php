<?php

namespace App\Http\Controllers\WorkOrders;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Models\WorkOrder;
use App\Services\WorkOrders\WorkOrderTimeEntryOverviewBuilder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Read-only segnatempo of a commessa (spec 0467). Gated on the OWNING
 * commessa through WorkOrderPolicy::viewInvoices, the same gate of the
 * proforma tabs (user decision D-1); the cost needs `time-entries.viewCost`
 * on top (D-2).
 */
class WorkOrderTimeEntryController extends BaseApiController
{
    use AuthorizesRequests;

    public function __construct(private readonly WorkOrderTimeEntryOverviewBuilder $overview) {}

    /**
     * GET /api/work-orders/{workOrder}/time-entries
     */
    public function index(Request $request, WorkOrder $workOrder): JsonResponse
    {
        try {
            $this->authorize('viewInvoices', $workOrder);

            return $this->ok($this->overview->build($workOrder, $request->user()->can('time-entries.viewCost')));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['workOrder' => $workOrder->id]);
        }
    }
}
