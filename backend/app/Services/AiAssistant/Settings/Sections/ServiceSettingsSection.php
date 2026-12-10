<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\ServiceSectionRequest;
use App\Http\Resources\AiAssistant\Sections\ServiceSectionResource;
use App\Models\AiAssistantSetting;

/** Service and keys. Placeholder: today it only tells whether the server holds the OpenRouter key
 * (never its value); the ticket that builds it replaces this with the active service and the keys. */
class ServiceSettingsSection extends PlaceholderSettingsSection
{
    public function key(): string
    {
        return 'service';
    }

    public function requestClass(): string
    {
        return ServiceSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return ServiceSectionResource::class;
    }

    public function read(AiAssistantSetting $row): mixed
    {
        return ['openrouter_key_present' => filled(config('ai-assistant.openrouter.api_key'))];
    }
}
