<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

use App\Services\AiAssistant\Settings\AiEmptyScreen;
use App\Services\AiAssistant\Settings\AiEmptyScreenDefaults;

/** Validation of the empty screen section: every language carries a text and exactly three suggestions. */
class EmptyScreenSectionRequest extends SettingsSectionRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [];
        foreach (array_keys(AiEmptyScreenDefaults::all()) as $locale) {
            $rules[$locale] = ['required', 'array:text,suggestions'];
            $rules["$locale.text"] = ['required', 'string', 'max:'.AiEmptyScreen::TEXT_MAX, 'regex:/\S/u'];
            $rules["$locale.suggestions"] = ['required', 'array', 'size:'.AiEmptyScreen::SUGGESTIONS];
            $rules["$locale.suggestions.*"] = ['required', 'string', 'max:'.AiEmptyScreen::SUGGESTION_MAX, 'regex:/\S/u'];
        }

        return $rules;
    }
}
