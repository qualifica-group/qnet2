<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

/** Validation of the instructions section. */
class InstructionsSectionRequest extends SettingsSectionRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'instructions' => ['sometimes', 'nullable', 'string', 'max:'.config('ai-assistant.settings.instructions_max_chars')],
        ];
    }
}
