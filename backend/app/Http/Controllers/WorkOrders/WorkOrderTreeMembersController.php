<?php

declare(strict_types=1);

namespace App\Http\Controllers\WorkOrders;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\WorkOrders\WorkOrderTreeMembersRequest;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\WorkOrders\Tree\WorkOrderTreeMembers;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * GET /api/work-orders/tree/work-orders (spec 0445): the commesse of one node
 * of the Albero, for its popup.
 */
class WorkOrderTreeMembersController extends BaseApiController
{
    use AuthorizesRequests;

    public function __construct(private readonly WorkOrderTreeMembers $members) {}

    public function __invoke(WorkOrderTreeMembersRequest $request): JsonResponse
    {
        try {
            $this->authorize('viewAny', WorkOrder::class);

            /** @var User $actor */
            $actor = $request->user();

            return $this->ok($this->members->handle($request->steps(), $request->parentCategoryId(), $actor));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
