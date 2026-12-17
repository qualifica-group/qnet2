<?php

declare(strict_types=1);

namespace App\Http\Controllers\Wea;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Wea\OfferIndexRequest;
use App\Services\Wea\Offers\OfferListService;
use Illuminate\Http\JsonResponse;

/**
 * `GET /api/wea/offers`: the legacy `GET /api/v2/offers` computed from qnet-2 (spec 0464).
 *
 * Applied filters: search (title, code, notes, legacy id), customer_id, opportunity_id,
 * assigned_to, business_unit, sede_id, status_quotation, date_from, date_to, page, limit (or per_page).
 * Accepted and ignored: none. `pagination.offset` is the page number, as in the legacy.
 */
class OfferController extends BaseApiController
{
    public function index(OfferIndexRequest $request, OfferListService $offers): JsonResponse
    {
        $result = $offers->handle($request->validated(), $request->page(), $request->limit());

        return $this->paginatedResponse(
            items: $result['items'],
            total: $result['total'],
            offset: $request->page(),
            limit: $request->limit(),
        );
    }
}
