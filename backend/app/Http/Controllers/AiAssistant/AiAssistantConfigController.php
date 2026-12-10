<?php

namespace App\Http\Controllers\AiAssistant;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Services\AiAssistant\Agent\ConnectorClient;
use App\Services\AiAssistant\Agent\OpenRouterAgentClient;
use App\Services\AiAssistant\AiModelCapabilities;
use App\Services\AiAssistant\Mentions\AiMentionRegistry;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use App\Services\AiAssistant\Settings\AiEmptyScreenService;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * GET /api/ai-assistant/config — what the UI needs to render the assistant.
 * Never exposes provider keys, base URLs or the connector secret (spec 0347 AC-002, spec 0433).
 */
class AiAssistantConfigController extends BaseApiController
{
    public function __construct(
        private readonly AiMentionRegistry $registry,
        private readonly AiModelCapabilities $capabilities,
        private readonly AiAssistantSettingsService $settings,
        private readonly AiOperatingParametersService $parameters,
        private readonly AiEmptyScreenService $emptyScreens,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        try {
            $settings = $this->settings->effective();
            $limits = $this->parameters->current();
            $configured = OpenRouterAgentClient::isConfigured() && ConnectorClient::isConfigured();

            return $this->ok([
                'floating_enabled' => $settings->surfaces->floatingEnabled,
                'page_enabled' => $settings->surfaces->pageEnabled,
                'enabled' => $settings->enabled,
                'configured' => $configured,
                'driver' => $configured ? 'openrouter' : null,
                'model' => $configured ? $settings->modelId : null,
                'limits' => [
                    'max_message_chars' => (int) $limits->get('max_message_chars'),
                    'guide_max_chars' => (int) $limits->get('guide_max_chars'),
                    'max_mentions' => (int) $limits->get('max_mentions'),
                    'max_files' => (int) $limits->get('max_files'),
                    'max_file_size_kb' => (int) $limits->get('max_file_size_kb'),
                    'accepts_attachments' => $this->capabilities->acceptsAttachments(),
                    'accepted_mimes' => array_values((array) config('ai-assistant.accepted_mimes')),
                    'poll_interval_ms' => (int) $limits->get('agent.poll_interval_ms'),
                ],
                'empty_screen' => $this->emptyScreens->get(app()->getLocale())->toArray(),
                'mention_modules' => $this->registry->availableModules($request->user()),
            ]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
