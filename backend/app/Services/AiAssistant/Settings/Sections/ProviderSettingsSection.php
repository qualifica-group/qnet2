<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\ProviderSectionRequest;
use App\Http\Resources\AiAssistant\Sections\ProviderSectionResource;

/** Preferred provider (OpenRouter). Placeholder: the ticket that builds it fills this class, its request and its resource. */
class ProviderSettingsSection extends PlaceholderSettingsSection
{
    public function key(): string
    {
        return 'provider';
    }

    public function requestClass(): string
    {
        return ProviderSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return ProviderSectionResource::class;
    }
}
