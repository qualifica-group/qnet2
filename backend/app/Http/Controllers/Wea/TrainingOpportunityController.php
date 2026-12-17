<?php

declare(strict_types=1);

namespace App\Http\Controllers\Wea;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Wea\TrainingOpportunityIndexRequest;
use App\Services\Wea\TrainingOpportunities\TrainingOpportunityService;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/wea/opportunities/formazione, replica of the legacy `GET /api/v2/opportunities/formazione`
 * (spec 0464). In this endpoint `pagination.offset` is the PAGE NUMBER, as in the legacy.
 *
 * Accepted and ignored (qnet-2 keeps no course data on the learner): tipo_corso, annualita, cpi,
 * id_stato, stato_corso_formazione. `provincia_residenza` matches the province name only.
 */
class TrainingOpportunityController extends BaseApiController
{
    public function __construct(private readonly TrainingOpportunityService $service) {}

    public function index(TrainingOpportunityIndexRequest $request): JsonResponse
    {
        $result = $this->service->page($request->validated());

        return $this->paginatedResponse(
            items: $result['items'],
            total: $result['total'],
            offset: $result['page'],
            limit: $result['per_page'],
        );
    }
}
