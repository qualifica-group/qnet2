<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\EmptyScreenSectionRequest;
use App\Http\Resources\AiAssistant\Sections\EmptyScreenSectionResource;

/** Empty screen text and suggestions. Placeholder: the ticket that builds it fills this class, its request and its resource. */
class EmptyScreenSettingsSection extends PlaceholderSettingsSection
{
    public function key(): string
    {
        return 'empty_screen';
    }

    public function requestClass(): string
    {
        return EmptyScreenSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return EmptyScreenSectionResource::class;
    }
}
