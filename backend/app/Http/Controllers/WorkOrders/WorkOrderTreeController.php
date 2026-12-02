<?php

declare(strict_types=1);

namespace App\Http\Controllers\WorkOrders;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\WorkOrders\WorkOrderTreeRequest;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\WorkOrders\Tree\WorkOrderTreeBuilder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * GET /api/work-orders/tree (spec 0445): the Commesse "Albero", the visible
 * commesse grouped on the requested levels with each node's totals.
 */
class WorkOrderTreeController extends BaseApiController
{
    use AuthorizesRequests;

    public function __construct(private readonly WorkOrderTreeBuilder $builder) {}

    public function __invoke(WorkOrderTreeRequest $request): JsonResponse
    {
        try {
            $this->authorize('viewAny', WorkOrder::class);

            /** @var User $actor */
            $actor = $request->user();

            return $this->ok($this->builder->handle($request->levels(), $request->parentCategoryId(), $actor));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
