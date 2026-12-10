<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\WritesSectionRequest;
use App\Http\Resources\AiAssistant\Sections\WritesSectionResource;

/** Thresholds and limits of the writes. Placeholder: the ticket that builds it fills this class, its request and its resource. */
class WritesSettingsSection extends PlaceholderSettingsSection
{
    public function key(): string
    {
        return 'writes';
    }

    public function requestClass(): string
    {
        return WritesSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return WritesSectionResource::class;
    }
}
