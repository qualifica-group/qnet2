<?php

namespace App\Http\Controllers\WorkOrders;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Resources\WorkOrderPhaseChangeResource;
use App\Models\WorkOrder;
use App\Models\WorkOrderPhaseChange;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * The phase history of one commessa (spec 0459, D-4), newest first, gated on
 * the commessa's own `view`.
 */
class WorkOrderPhaseChangeController extends BaseApiController
{
    use AuthorizesRequests;

    public function index(WorkOrder $workOrder): JsonResponse
    {
        try {
            $this->authorize('view', $workOrder);

            $changes = WorkOrderPhaseChange::query()
                ->where('work_order_id', $workOrder->id)
                ->with('changedBy')
                ->orderByDesc('changed_at')
                ->orderByDesc('id')
                ->get();

            return $this->ok(WorkOrderPhaseChangeResource::collection($changes));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['workOrder' => $workOrder->id]);
        }
    }
}
