<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant;

use App\Services\AiAssistant\Settings\Sections\ServiceSettingsSection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * GET /api/ai-assistant/suggested-prices (spec 0456): the model id travels in the query because it can
 * contain a slash. Only the direct services have prices to suggest.
 */
class AiAssistantSuggestedPricesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'service' => ['required', Rule::in(array_map(fn ($service): string => $service->value, ServiceSettingsSection::directServices()))],
            'model_id' => ['required', 'string', 'max:120'],
        ];
    }
}
