<?php

declare(strict_types=1);

namespace App\Http\Controllers\AiAssistant;

use App\Enums\AiService;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\AiAssistant\AiProviderCatalogRequest;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Catalog\OpenRouterProviderList;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The providers of a model on OpenRouter for the super-admin (spec 0456), filtered by the data collection
 * criteria already saved; the browser never calls OpenRouter.
 */
class AiProviderCatalogController extends BaseApiController
{
    public function __construct(
        private readonly OpenRouterProviderList $providers,
        private readonly AiAssistantSettingsService $settings,
        private readonly ApiKeySource $keys,
    ) {}

    /**
     * GET /api/ai-assistant/catalog/providers?service=openrouter&model=author/slug
     */
    public function index(AiProviderCatalogRequest $request): JsonResponse
    {
        try {
            $model = $request->validated('model');
            $routing = $this->settings->effective()->routing;
            $zdr = (bool) $routing['zdr'];
            $dataCollection = (string) $routing['data_collection'];
            $requireParameters = (bool) $routing['require_parameters'];
            $effort = $request->validated('reasoning_effort');
            // The answer changes with the criteria and with the key, which unlocks the speed figures
            $key = $this->keys->keyFor(AiService::OpenRouter);
            $keyTag = blank($key) ? '0' : hash_hmac('sha256', (string) $key, (string) config('app.key'));
            $cacheKey = implode(':', ['ai-assistant:catalog:providers', $model, (int) $zdr, $dataCollection, (int) $requireParameters, $effort ?? '', $keyTag]);

            return $this->ok(Cache::remember(
                $cacheKey,
                (int) config('ai-assistant.settings.models_cache_seconds'),
                fn (): array => $this->providers->forModel($model, $zdr, $dataCollection, $requireParameters, $effort)->toArray(),
            ));
        } catch (ModelCatalogUnavailableException) {
            return $this->fail(__('The model list is not available. Try again later.'), Response::HTTP_SERVICE_UNAVAILABLE);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
