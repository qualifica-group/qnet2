<?php

declare(strict_types=1);

namespace App\Http\Controllers\AiAssistant;

use App\Enums\AiService;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\AiAssistant\UpdateServiceKeyRequest;
use App\Http\Resources\AiAssistant\AiAssistantSettingsResource;
use App\Services\AiAssistant\Credentials\AiServiceCredentialService;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The key of one service, applied or removed on its own (spec assistente-ai-impostazioni-ui, ticket 02).
 * Authorization is the `super-admin` route middleware, as for the other settings. The answer is the settings,
 * which carry the status of each key and never the key.
 */
class AiServiceKeyController extends BaseApiController
{
    public function __construct(
        private readonly AiServiceCredentialService $credentials,
        private readonly AiAssistantSettingsService $settings,
    ) {}

    /**
     * PUT /api/ai-assistant/service-keys/{service}
     */
    public function update(string $service): JsonResponse
    {
        $target = AiService::tryFrom($service);
        if ($target === null) {
            return $this->fail(__('Not found.'), Response::HTTP_NOT_FOUND);
        }

        try {
            // Resolving the request validates the key only for a known service
            $request = app(UpdateServiceKeyRequest::class);
            $this->credentials->apply([$target->value => $request->validated('api_key')], [], $request->user());

            return $this->ok(new AiAssistantSettingsResource($this->settings->current()));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * DELETE /api/ai-assistant/service-keys/{service}
     */
    public function destroy(Request $request, string $service): JsonResponse
    {
        $target = AiService::tryFrom($service);
        if ($target === null) {
            return $this->fail(__('Not found.'), Response::HTTP_NOT_FOUND);
        }

        try {
            $this->credentials->apply([], [$target->value], $request->user());

            return $this->ok(new AiAssistantSettingsResource($this->settings->current()));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
