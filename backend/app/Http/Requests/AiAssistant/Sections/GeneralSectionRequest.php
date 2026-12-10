<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

use App\Models\AiSpendLimit;

/** Validation of the general section: the switch and the cap for each person (the company one has its own page). */
class GeneralSectionRequest extends SettingsSectionRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['sometimes', 'boolean'],
            'spend_cap_person_usd' => ['sometimes', ...AiSpendLimit::AMOUNT_RULES],
        ];
    }
}
