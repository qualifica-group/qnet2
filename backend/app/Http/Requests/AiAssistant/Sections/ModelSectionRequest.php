<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

/** Validation of the model section. Whether the model is in the OpenRouter list is checked by ModelSettingsSection. */
class ModelSectionRequest extends SettingsSectionRequest
{
    public const string MODEL_ID_PATTERN = '/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.:-]+$/';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'model_id' => ['sometimes', 'string', 'max:120', 'regex:'.self::MODEL_ID_PATTERN],
        ];
    }
}
