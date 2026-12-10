<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

use App\Enums\AiService;
use Illuminate\Validation\Rule;

/**
 * The active service. The keys have their own routes (`service-keys/{service}`); the prices of the direct
 * services are not saved, they come from the public OpenRouter catalog.
 */
class ServiceSectionRequest extends SettingsSectionRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'service' => ['sometimes', 'required', Rule::enum(AiService::class)],
        ];
    }
}
