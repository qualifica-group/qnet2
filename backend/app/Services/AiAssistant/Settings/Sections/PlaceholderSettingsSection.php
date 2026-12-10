<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Models\AiAssistantSetting;
use App\Models\User;

/**
 * Base of a section registered but not built yet: it reads nothing and saves nothing. The ticket that
 * builds the section overrides `read()` and `save()` in its own class.
 */
abstract class PlaceholderSettingsSection implements SettingsSection
{
    public function read(AiAssistantSetting $row): mixed
    {
        return [];
    }

    public function save(AiAssistantSetting $row, array $validated, User $actor): void {}
}
