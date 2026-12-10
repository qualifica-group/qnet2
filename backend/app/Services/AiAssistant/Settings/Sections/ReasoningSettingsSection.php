<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\ReasoningSectionRequest;
use App\Http\Resources\AiAssistant\Sections\ReasoningSectionResource;

/** Reasoning level. Placeholder: the ticket that builds it fills this class, its request and its resource. */
class ReasoningSettingsSection extends PlaceholderSettingsSection
{
    public function key(): string
    {
        return 'reasoning';
    }

    public function requestClass(): string
    {
        return ReasoningSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return ReasoningSectionResource::class;
    }
}
