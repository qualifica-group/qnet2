<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\FallbacksSectionRequest;
use App\Http\Resources\AiAssistant\Sections\FallbacksSectionResource;

/** Fallback models. Placeholder: the ticket that builds it fills this class, its request and its resource. */
class FallbacksSettingsSection extends PlaceholderSettingsSection
{
    public function key(): string
    {
        return 'fallbacks';
    }

    public function requestClass(): string
    {
        return FallbacksSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return FallbacksSectionResource::class;
    }
}
