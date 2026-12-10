<?php

declare(strict_types=1);

namespace App\Http\Controllers\AiAssistant;

use App\Enums\AiService;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\AiAssistant\AiAssistantSuggestedPricesRequest;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * Prices proposed to the admin for a model of a direct service, from the public OpenRouter catalog (spec 0456).
 * The browser never calls OpenRouter; `prices` is null when the catalog does not list the model.
 */
class AiAssistantSuggestedPricesController extends BaseApiController
{
    public function __construct(private readonly DirectModelPriceService $prices) {}

    /**
     * GET /api/ai-assistant/suggested-prices?service=anthropic&model_id=claude-sonnet-4-5
     */
    public function __invoke(AiAssistantSuggestedPricesRequest $request): JsonResponse
    {
        try {
            $suggested = $this->prices->prefill(AiService::from($request->validated('service')), $request->validated('model_id'));

            return $this->ok(['prices' => $suggested?->toArray()]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
