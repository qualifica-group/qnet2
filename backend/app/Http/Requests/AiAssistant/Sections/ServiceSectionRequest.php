<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

use App\Enums\AiService;
use App\Services\AiAssistant\Settings\Sections\ServiceSettingsSection;
use Illuminate\Validation\Rule;

/**
 * Service and prices. The keys have their own routes (`service-keys/{service}`). The prices of the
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
            'direct_prices' => ['sometimes', 'array', 'list'],
            'direct_prices.*.service' => ['required', Rule::in($direct)],
            'direct_prices.*.model_id' => ['required', 'string', 'max:120'],
            'direct_prices.*.prices' => ['required', 'array'],
        ];
    }
}
