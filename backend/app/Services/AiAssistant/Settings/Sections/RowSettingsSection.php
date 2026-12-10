<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Models\AiAssistantSetting;
use App\Models\User;

/** Base of a section whose values are columns of the single settings row. */
abstract class RowSettingsSection implements SettingsSection
{
    public function read(AiAssistantSetting $row): mixed
    {
        return $row;
    }

    public function save(AiAssistantSetting $row, array $validated, User $actor): void
    {
        $row->fill($this->columns($validated));
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    abstract protected function columns(array $validated): array;
}
