<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant;

use App\Enums\AiService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** GET /api/ai-assistant/models (spec 0456): the service whose models are listed; OpenRouter when it is left out. */
class AiAssistantModelCatalogRequest extends FormRequest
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
            'service' => ['sometimes', 'string', Rule::enum(AiService::class)],
        ];
    }

    public function service(): AiService
    {
        return AiService::tryFrom((string) $this->validated('service')) ?? AiService::OpenRouter;
    }
}
