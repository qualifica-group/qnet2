<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\AdvancedSectionRequest;
use App\Http\Resources\AiAssistant\Sections\AdvancedSectionResource;
use App\Models\AiAssistantSetting;
use App\Models\User;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use App\Services\AiAssistant\Settings\AiSurfacesService;

/**
 * Operating parameters and surface switches (spec 0456, ADR 0029). The parameters are saved as one
 * validated document; the switches are two columns of the settings row, which the orchestrator saves.
 */
class AdvancedSettingsSection implements SettingsSection
{
    public function __construct(
        private readonly AiOperatingParametersService $parameters,
        private readonly AiSurfacesService $surfaces,
    ) {}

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

    public function read(AiAssistantSetting $row): mixed
    {
        $surfaces = $this->surfaces->current();

        return [
            'parameters' => $this->parameters->describe(),
            'surfaces' => ['floating_enabled' => $surfaces->floatingEnabled, 'page_enabled' => $surfaces->pageEnabled],
        ];
    }

    public function save(AiAssistantSetting $row, array $validated, User $actor): void
    {
        // Step 1: the parameters, which may refuse the whole change
        if (isset($validated['parameters'])) {
            $this->parameters->save($validated['parameters']);
        }

        // Step 2: the switches follow the row
        foreach (['floating_enabled', 'page_enabled'] as $switch) {
            if (array_key_exists($switch, $validated)) {
                $row->{$switch} = $validated[$switch];
            }
        }
    }
}
