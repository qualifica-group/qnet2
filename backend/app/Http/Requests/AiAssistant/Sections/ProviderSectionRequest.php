<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

/** Validation of the provider section: the tag of the preferred OpenRouter provider, or null for the fastest at the moment. */
class ProviderSectionRequest extends SettingsSectionRequest
{
    /** Tags look like `deepinfra/fp8`; the value only travels in the JSON body of a request, never in a URL. */
    private const string TAG_PATTERN = '/^[A-Za-z0-9_.:\/-]+$/';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'preferred_provider' => ['sometimes', 'nullable', 'string', 'max:120', 'regex:'.self::TAG_PATTERN],
        ];
    }
}
