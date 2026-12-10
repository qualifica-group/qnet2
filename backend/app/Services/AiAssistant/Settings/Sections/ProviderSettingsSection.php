<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\ProviderSectionRequest;
use App\Http\Resources\AiAssistant\Sections\ProviderSectionResource;

/** The provider preferred for the main model (OpenRouter); null is "the fastest at the moment". */
class ProviderSettingsSection extends RowSettingsSection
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

    protected function columns(array $validated): array
    {
        return $validated;
    }
}
