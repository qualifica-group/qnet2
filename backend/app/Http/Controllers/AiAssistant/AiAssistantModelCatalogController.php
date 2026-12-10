<?php

declare(strict_types=1);

namespace App\Http\Controllers\AiAssistant;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\AiAssistant\AiAssistantModelProvidersRequest;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelFamily;
use App\Services\AiAssistant\Catalog\OpenRouterUsageStats;
use App\Services\AiAssistant\Settings\OpenRouterCatalog;
use App\Services\AiAssistant\Settings\OpenRouterCatalogUnavailableException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Models, families and providers offered to the super-admin (spec 0433, 0456), read by the backend
 * from OpenRouter; the browser never calls OpenRouter.
 */
class AiAssistantModelCatalogController extends BaseApiController
{
    public function __construct(
        private readonly OpenRouterCatalog $catalog,
        private readonly OpenRouterUsageStats $usage,
    ) {}

    /**
     * GET /api/ai-assistant/models: the whole list (no pagination) and the families as an aggregate. Each
     * model carries its trend and tool usage; `as_of` and `unavailable_reason` say where those come from.
     */
    public function index(): JsonResponse
    {
        try {
            // Step 1: the list first, so a failure of the usage figures never hides it
            $models = $this->catalog->models();
            $usage = $this->usage->get();

            // Step 2: models with their usage, families, and the source of the figures
            return $this->ok([
                'models' => array_map(fn (ModelDescriptor $model): array => [
                    ...$model->toArray(),
                    'trend_rank' => $usage->trendRank[$model->id] ?? null,
                    'tool_usage_7d' => $usage->toolUsage7d[$model->id] ?? null,
                ], $models),
                'families' => array_map(fn (ModelFamily $family): array => $family->toArray(), ModelFamily::aggregate($models)),
                'as_of' => $usage->asOf,
                'unavailable_reason' => $usage->unavailableReason,
            ]);
        } catch (OpenRouterCatalogUnavailableException) {
            return $this->unavailable();
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * GET /api/ai-assistant/models/providers?model_id=author/slug
     */
    public function providers(AiAssistantModelProvidersRequest $request): JsonResponse
    {
        try {
            return $this->ok($this->catalog->providers($request->validated('model_id')));
        } catch (OpenRouterCatalogUnavailableException) {
            return $this->unavailable();
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    private function unavailable(): JsonResponse
    {
        return $this->fail(__('The model list is not available. Try again later.'), Response::HTTP_SERVICE_UNAVAILABLE);
    }
}
