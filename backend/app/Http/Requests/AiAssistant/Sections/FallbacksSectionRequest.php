<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

/** Validation of the reserve list: the ids in order. The count, the service and the inputs are checked by the section. */
class FallbacksSectionRequest extends SettingsSectionRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'reserves' => ['present', 'array', 'list'],
            'reserves.*' => ['required', 'string', 'max:120'],
        ];
    }
}
