<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

/** Validation of the general section: switch and spend caps. */
class GeneralSectionRequest extends SettingsSectionRequest
{
    private const string MAX_CAP = '9999999999.99';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['sometimes', 'boolean'],
            'spend_cap_person_usd' => ['sometimes', 'nullable', 'decimal:0,2', 'min:0', 'max:'.self::MAX_CAP],
            'spend_cap_total_usd' => ['sometimes', 'nullable', 'decimal:0,2', 'min:0', 'max:'.self::MAX_CAP],
        ];
    }
}
