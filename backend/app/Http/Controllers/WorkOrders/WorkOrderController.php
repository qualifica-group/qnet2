<?php

namespace App\Http\Controllers\WorkOrders;

use App\Authorization\AuthorizationRegistry;
use App\Authorization\ResourcePermissionsBuilder;
use App\Enums\FormMode;
use App\Enums\HttpStatusEnum;
use App\Enums\WorkOrderType;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\WorkOrders\StoreStandaloneProjectWorkOrderRequest;
use App\Http\Requests\WorkOrders\StoreWorkOrderRequest;
use App\Http\Requests\WorkOrders\UpdateWorkOrderRequest;
use App\Http\Requests\WorkOrders\WorkOrderFormContextRequest;
use App\Http\Resources\WorkOrderFormContextResource;
use App\Http\Resources\WorkOrderResource;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\WorkOrderService;
use App\WorkOrders\WorkOrderAttributeResolver;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * CRUD endpoints for the `work-orders` resource (spec 0093), backing the
 * backend-driven table row-actions (view/edit/delete) plus create.
 *
 * Thin controller: validation (FormRequest), server-side authorization
 * (WorkOrderPolicy), Service call, response. No business logic, no queries.
 *
 * show/store/update also attach the `permissions` metadata block (spec 0004)
 * via ResourcePermissionsBuilder, contextual to the returned model.
 *
 * @see WorkOrderService
 */
class WorkOrderController extends BaseApiController
{
    use AuthorizesRequests;

    public function __construct(
        private readonly WorkOrderService $service,
        private readonly AuthorizationRegistry $authorization,
        private readonly ResourcePermissionsBuilder $permissionsBuilder,
        private readonly WorkOrderAttributeResolver $attributeResolver,
    ) {}

    /**
     * POST /api/work-orders/form-context (spec 0098, D-7): live preview of
     * the applicable "Informazioni aggiuntive" and their layout for the
     * `quote_line_ids` composed so far — serves BOTH the WorkOrder form and
     * the Contract's "Programma" dialog. Authorization is the resource-level
     * `create` OR `update` ability (frozen api-contract): neither maps to a
     * single model instance here, so it is checked directly rather than via
     * WorkOrderPolicy's own per-record `update`.
     */
    public function formContext(WorkOrderFormContextRequest $request): JsonResponse
    {
        try {
            $user = $request->user();
            Gate::allowIf($user !== null && ($this->canCreateAnyType($user) || $user->can('work-orders.update')));

            return $this->ok(new WorkOrderFormContextResource(
                $this->attributeResolver->formContext($request->quoteLineIds(), FormMode::Create, $request->productIds(), $request->productCategoryIds()),
            ));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * GET /api/work-orders/next-code — non-binding preview of the next
     * sequential `code` (D-1), for the create form's auto-fill.
     */
    public function nextCode(Request $request): JsonResponse
    {
        try {
            Gate::allowIf($this->canCreateAnyType($request->user()));

            return $this->ok(['code' => $this->service->previewNextCode()]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * GET /api/work-orders/{workOrder} — single work order (view row-action).
     */
    public function show(Request $request, WorkOrder $workOrder): JsonResponse
    {
        try {
            $this->authorize('view', $workOrder);

            $workOrder = $this->service->loadDetail($workOrder);

            return $this->okWithPermissions(
                new WorkOrderResource($workOrder),
                $this->buildPermissions($request->user(), $workOrder),
            );
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['workOrder' => $workOrder->id]);
        }
    }

    /**
     * POST /api/work-orders — create a new work order.
     */
    public function store(StoreWorkOrderRequest $request): JsonResponse
    {
        try {
            $data = $request->toData();
            $this->authorize('create', [WorkOrder::class, $data->type]);

            $workOrder = $this->service->create($data);

            return $this->okWithPermissions(
                new WorkOrderResource($workOrder),
                $this->buildPermissions($request->user(), $workOrder),
                'Created',
                HttpStatusEnum::CREATED,
            );
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/project-work-orders — a project commessa born without any
     * offer (spec 0431). Same ability as the create from an offer.
     */
    public function storeStandaloneProject(StoreStandaloneProjectWorkOrderRequest $request): JsonResponse
    {
        try {
            $this->authorize('create', [WorkOrder::class, WorkOrderType::Project]);

            $workOrder = $this->service->create($request->toData());

            return $this->okWithPermissions(
                new WorkOrderResource($workOrder),
                $this->buildPermissions($request->user(), $workOrder),
                'Created',
                HttpStatusEnum::CREATED,
            );
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * PUT/PATCH /api/work-orders/{workOrder} — update an existing work order.
     * A payload of the closure keys alone is the "Chiusura forzata"/"Riapri"
     * action (WorkOrderPolicy::manage); anything else is the form (`update`).
     */
    public function update(UpdateWorkOrderRequest $request, WorkOrder $workOrder): JsonResponse
    {
        try {
            $this->authorize($request->isClosureOnly() ? 'manage' : 'update', $workOrder);

            $data = $request->toData();

            // Turning a commessa into a project one, or back, is creating or
            // removing a project commessa (user decision 2026-12-09).
            if ($data->type !== null && $data->type !== $workOrder->type) {
                $this->authorize('create', [WorkOrder::class, WorkOrderType::Project]);
            }

            $workOrder = $this->service->update($workOrder, $data);

            return $this->okWithPermissions(
                new WorkOrderResource($workOrder),
                $this->buildPermissions($request->user(), $workOrder),
            );
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['workOrder' => $workOrder->id]);
        }
    }

    /**
     * DELETE /api/work-orders/{workOrder} — delete a work order
     * (WorkOrderService::delete(), spec 0093 D-11).
     */
    public function destroy(WorkOrder $workOrder): JsonResponse
    {
        try {
            $this->authorize('delete', $workOrder);

            $this->service->delete($workOrder);

            return $this->noContent();
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['workOrder' => $workOrder->id]);
        }
    }

    /**
     * The `permissions` block for $model, contextual to $actor (spec 0004).
     *
     * @return array<string, mixed>
     */
    private function buildPermissions(User $actor, ?WorkOrder $model): array
    {
        return $this->permissionsBuilder->build($this->authorization->resolve('work-orders'), $actor, $model);
    }

    /** Whoever may create a commessa of either type (`work-orders.create` or `project-work-orders.create`). */
    private function canCreateAnyType(?User $user): bool
    {
        return $user !== null && ($user->can('create', WorkOrder::class) || $user->can('create', [WorkOrder::class, WorkOrderType::Project]));
    }
}
