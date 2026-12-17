<?php

declare(strict_types=1);

namespace App\Http\Controllers\Wea;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Wea\OrderIndexRequest;
use App\Models\WorkOrder;
use App\Services\Wea\Orders\OrderListService;
use Illuminate\Http\JsonResponse;

/**
 * Replica of the legacy `GET /api/v2/orders` and `GET /api/v2/orders/{id}` (spec 0464),
 * computed from qnet-2. `{id}` is the LEGACY order number (`work_orders.old_id`);
 * `by-qnet2/{qnet2Id}` reads a commessa born in qnet-2 by its own id.
 *
 * Applied filters: page, per_page, status, search, customer_id, month, filter_service,
 * filter_status_consulenza, filter_user, business_unit_id, societa_aziendale_id,
 * sede_operativa_id, sort_by, sort_direction. Accepted and ignored: ag_grid_filters.
 * `pagination.offset` is the row offset, as in the legacy.
 */
class OrderController extends BaseApiController
{
    private const string NOT_FOUND = 'Commessa non trovata';

    public function index(OrderIndexRequest $request, OrderListService $orders): JsonResponse
    {
        $result = $orders->page($request->validated(), $request->page(), $request->perPage(), $request->serviceCode());

        return $this->paginatedResponse(
            items: $result['items'],
            total: $result['total'],
            offset: ($request->page() - 1) * $request->perPage(),
            limit: $request->perPage(),
        );
    }

    public function show(int $id, OrderListService $orders): JsonResponse
    {
        return $this->single(WorkOrder::query()->where('old_id', $id)->orderBy('id')->first(), $orders);
    }

    public function showByQnet2Id(int $qnet2Id, OrderListService $orders): JsonResponse
    {
        return $this->single(WorkOrder::query()->find($qnet2Id), $orders);
    }

    private function single(?WorkOrder $workOrder, OrderListService $orders): JsonResponse
    {
        if ($workOrder === null) {
            return $this->fail(self::NOT_FOUND, 404);
        }

        return $this->ok($orders->single($workOrder));
    }
}
