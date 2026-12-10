<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

use App\Services\AiAssistant\Instructions\AiInstructionSectionService;
use App\Services\AiAssistant\Settings\AiInstructionSections;

/** Validation of the instructions section: texts to save and sections to restore, by section key. */
class InstructionsSectionRequest extends SettingsSectionRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $keys = implode(',', AiInstructionSections::KEYS);

        return [
            'instruction_sections' => ['sometimes', 'array:'.$keys],
            'instruction_sections.*' => ['string', 'max:'.app(AiInstructionSectionService::class)->maxChars()],
            'reset_instruction_sections' => ['sometimes', 'array'],
            'reset_instruction_sections.*' => ['string', 'in:'.$keys],
        ];
    }
}
