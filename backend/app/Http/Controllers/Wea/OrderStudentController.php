<?php

declare(strict_types=1);

namespace App\Http\Controllers\Wea;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Models\WorkOrder;
use App\Services\Wea\OrderStudents\OrderStudentsService;
use Illuminate\Http\JsonResponse;

/**
 * Replica of the legacy `GET /api/v2/orders/{orderId}/students` (spec 0464):
 * `index` takes the LEGACY order number (`work_orders.old_id`), `indexByQnet2Id`
 * the qnet-2 id, so a commessa born in qnet-2 can be read too (its learners
 * carry `order_id` null, D-2).
 */
class OrderStudentController extends BaseApiController
{
    public function __construct(private readonly OrderStudentsService $students) {}

    public function index(int $id): JsonResponse
    {
        return $this->answer(WorkOrder::query()->where('old_id', $id)->orderBy('id')->first());
    }

    public function indexByQnet2Id(int $qnet2Id): JsonResponse
    {
        return $this->answer(WorkOrder::query()->find($qnet2Id));
    }

    private function answer(?WorkOrder $workOrder): JsonResponse
    {
        if ($workOrder === null) {
            return $this->fail('Order not found.', 404);
        }

        $legacyOrderId = $workOrder->old_id === null ? null : (int) $workOrder->old_id;

        return $this->ok($this->students->handle($workOrder, $legacyOrderId));
    }
}
