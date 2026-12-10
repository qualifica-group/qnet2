<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

/**
 * Validation of the advanced section. The names and ranges of the parameters belong to the declared list,
 * which the service checks: here only the shape, so a refusal is reported under the name of the parameter.
 */
class AdvancedSectionRequest extends SettingsSectionRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'parameters' => ['sometimes', 'array'],
            'floating_enabled' => ['sometimes', 'boolean'],
            'page_enabled' => ['sometimes', 'boolean'],
        ];
    }
}
