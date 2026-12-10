<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

/**
 * Reads the two switches of the assistant surfaces, the floating window and the page (spec 0456, ADR 0029).
 * They live on the settings row and are saved with the "advanced" section; a never-saved switch follows the configuration.
 */
class AiSurfacesService
{
    public function __construct(private readonly AiAssistantSettingsService $settings) {}

    public function current(): AiSurfaces
    {
        return $this->settings->effective()->surfaces;
    }

    /** Named for the menu configuration: `[AiSurfacesService::class, 'pageEnabled']` is a `feature` of a menu item. */
    public function pageEnabled(): bool
    {
        return $this->current()->pageEnabled;
    }
}
