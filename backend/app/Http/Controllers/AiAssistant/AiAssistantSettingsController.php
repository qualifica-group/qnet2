<?php

declare(strict_types=1);

namespace App\Http\Controllers\AiAssistant;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Resources\AiAssistant\AiAssistantSettingsResource;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use App\Services\AiAssistant\Settings\OpenRouterCatalogUnavailableException;
use App\Services\AiAssistant\Settings\Sections\AiSettingsSections;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Settings of the AI assistant, read as a set of sections and saved one section at a time (spec 0433,
 * ticket 03). Authorization is the `super-admin` route middleware: no assignable permission.
 */
class AiAssistantSettingsController extends BaseApiController
{
    public function __construct(
        private readonly AiAssistantSettingsService $settings,
        private readonly AiSettingsSections $sections,
    ) {}

    /**
     * GET /api/ai-assistant/settings
     */
    public function show(): JsonResponse
    {
        try {
            return $this->ok(new AiAssistantSettingsResource($this->settings->current()));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * PUT /api/ai-assistant/settings/{section}
     */
    public function update(string $section): JsonResponse
    {
        $target = $this->sections->find($section);
        if ($target === null) {
            return $this->fail(__('Not found.'), Response::HTTP_NOT_FOUND);
        }

        try {
            // Resolving the request of the section validates it with that section's rules only
            $request = app($target->requestClass());

            return $this->ok(new AiAssistantSettingsResource(
                $this->settings->saveSection($target, $request->validated(), $request->user()),
            ));
        } catch (ValidationException $exception) {
            return $this->fail(__('The settings values are not valid.'), Response::HTTP_UNPROCESSABLE_ENTITY, $exception->errors());
        } catch (OpenRouterCatalogUnavailableException) {
            return $this->fail(__('The model list is not available. Try again later.'), Response::HTTP_SERVICE_UNAVAILABLE);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
