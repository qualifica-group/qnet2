<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

use App\Enums\AiService;
use App\Models\AiServiceCredential;
use App\Services\AiAssistant\Settings\Sections\ServiceSettingsSection;
use Illuminate\Validation\Rule;

/**
 * Service and keys. A key left empty keeps the saved one; `remove_api_keys` removes. The prices of the
 * direct services travel as the whole list; their numbers are validated by the price service.
 */
class ServiceSectionRequest extends SettingsSectionRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $direct = array_map(fn (AiService $service): string => $service->value, ServiceSettingsSection::directServices());

        return [
            'service' => ['sometimes', 'required', Rule::enum(AiService::class)],
            'api_keys' => ['sometimes', 'array:'.implode(',', AiService::values())],
            'api_keys.*' => ['nullable', 'string', 'min:'.AiServiceCredential::MIN_KEY_LENGTH, 'max:512'],
            'remove_api_keys' => ['sometimes', 'array'],
            'remove_api_keys.*' => ['distinct', Rule::enum(AiService::class)],
            'direct_prices' => ['sometimes', 'array', 'list'],
            'direct_prices.*.service' => ['required', Rule::in($direct)],
            'direct_prices.*.model_id' => ['required', 'string', 'max:120'],
            'direct_prices.*.prices' => ['required', 'array'],
        ];
    }
}
