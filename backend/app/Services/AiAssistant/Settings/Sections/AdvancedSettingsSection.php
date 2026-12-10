<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\AdvancedSectionRequest;
use App\Http\Resources\AiAssistant\Sections\AdvancedSectionResource;

/** Operating parameters. Placeholder: the ticket that builds it fills this class, its request and its resource. */
class AdvancedSettingsSection extends PlaceholderSettingsSection
{
    public function key(): string
    {
        return 'advanced';
    }

    public function requestClass(): string
    {
        return AdvancedSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return AdvancedSectionResource::class;
    }
}
