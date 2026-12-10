<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\GeneralSectionRequest;
use App\Http\Resources\AiAssistant\Sections\GeneralSectionResource;

/** General switch (the spend limits have their own page). */
class GeneralSettingsSection extends RowSettingsSection
{
    public function key(): string
    {
        return 'general';
    }

    public function requestClass(): string
    {
        return GeneralSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return GeneralSectionResource::class;
    }

    protected function columns(array $validated): array
    {
        return $validated;
    }
}
