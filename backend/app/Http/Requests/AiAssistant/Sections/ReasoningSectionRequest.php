<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

/** Validation of the reasoning level: a name or null. Which names the main model allows is checked by the section. */
class ReasoningSectionRequest extends SettingsSectionRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['reasoning_effort' => ['present', 'nullable', 'string', 'max:20']];
    }
}
