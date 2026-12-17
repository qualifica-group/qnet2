<?php

declare(strict_types=1);

namespace App\Http\Controllers\Wea;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Wea\CustomerIndexRequest;
use App\Services\Wea\Customers\CustomerListService;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/wea/customers: the legacy `GET /api/v2/customers` (CompanyController::index)
 * computed from qnet-2 registries (spec 0464).
 *
 * Applied filters: `search`, `assigned_ids`, `is_supplier`, `stato_convenzione` /
 * `agreement_status`, `classe_dimensionale` / `size_class`, `provinces`, `tags`,
 * `created_at`, `updated_at`. Sort: id, name, email, pec, phone, fax, fiscalcode, piva,
 * sdi, address, address2, zip, website, employees, is_supplier, note, agreement_status,
 * note_convenzione, size_class, created_at, updated_at (other legacy keys are accepted
 * and give the default order, updated_at desc).
 * Accepted and ignored: the structured `filters[...]` block (custom/favorite filters,
 * table filters).
 */
class CustomerController extends BaseApiController
{
    public function index(CustomerIndexRequest $request, CustomerListService $service): JsonResponse
    {
        $params = $request->toParams();
        $page = $service->handle($params);

        return $this->paginatedResponse(
            items: $page->items,
            total: $page->total,
            offset: $params->offset,
            limit: $params->limit,
        );
    }
}
