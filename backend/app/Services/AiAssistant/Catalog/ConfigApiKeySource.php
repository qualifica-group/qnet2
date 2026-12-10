<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

use App\Enums\AiService;

/**
 * Where the keys come from today: the OpenRouter key of the configuration. The other services have none
 * until their keys are saved on the settings page; the source then changes, not its readers.
 */
final class ConfigApiKeySource implements ApiKeySource
{
    public function keyFor(AiService $service): ?string
    {
        $key = $service === AiService::OpenRouter ? config('ai-assistant.openrouter.api_key') : null;

        return filled($key) ? (string) $key : null;
    }
}
