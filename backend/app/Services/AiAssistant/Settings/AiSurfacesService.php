<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use App\Models\User;

/**
 * Reads and saves the two switches of the assistant surfaces, the floating window and the page
 * (spec 0456, ADR 0029). They live on the settings row; a never-saved switch follows the configuration.
 */
class AiSurfacesService
{
    public function __construct(private readonly AiAssistantSettingsService $settings) {}

    public function current(): AiSurfaces
    {
        return $this->settings->effective()->surfaces;
    }

    public function save(AiSurfaces $surfaces, User $actor): AiSurfaces
    {
        $setting = $this->settings->current();
        $setting->floating_enabled = $surfaces->floatingEnabled;
        $setting->page_enabled = $surfaces->pageEnabled;
        $setting->updated_by_id = $actor->id;
        $setting->save();

        return $surfaces;
    }
}
