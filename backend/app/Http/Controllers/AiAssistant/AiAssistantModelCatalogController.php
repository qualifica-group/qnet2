<?php

declare(strict_types=1);

namespace App\Http\Controllers\AiAssistant;

use App\Enums\AiService;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\AiAssistant\AiAssistantModelCatalogRequest;
use App\Services\AiAssistant\Catalog\ModelCatalogs;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelFamily;
use App\Services\AiAssistant\Catalog\OpenRouterUsageSnapshot;
use App\Services\AiAssistant\Catalog\OpenRouterUsageStats;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Models and families offered to the super-admin (spec 0433, 0456), read by the backend from the
 * service asked for; the browser never calls a service.
 */
class AiAssistantModelCatalogController extends BaseApiController
{
    public function __construct(
        private readonly ModelCatalogs $catalogs,
        private readonly OpenRouterUsageStats $usage,
    ) {}

    /**
     * GET /api/ai-assistant/models?service=: the whole list (no pagination) and the families as an aggregate.
     * Each OpenRouter model carries its trend and tool usage; `as_of` and `unavailable_reason` say where those
     * come from. The other services have no usage figures: those fields are empty.
     */
    public function index(AiAssistantModelCatalogRequest $request): JsonResponse
    {
        try {
            // Step 1: the list first, so a failure of the usage figures never hides it
            $service = $request->service();
            $models = $this->catalogs->for($service)->models();
            $usage = $service === AiService::OpenRouter ? $this->usage->get() : new OpenRouterUsageSnapshot([], [], null, null);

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
        } catch (ModelCatalogUnavailableException) {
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
