<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant;

use App\Enums\AiService;
use App\Http\Requests\AiAssistant\Sections\ChainSectionRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * GET /api/ai-assistant/catalog/providers (spec 0456): the providers exist only on OpenRouter. The model id
 * travels in the query because it contains a slash; the pattern keeps anything else out of the URL built
 * towards OpenRouter.
 */
class AiProviderCatalogRequest extends FormRequest
{
    /** `.` and `..` pass the id pattern but would climb out of the model path towards OpenRouter. */
    private const string DOT_SEGMENT_PATTERN = '/(^|\/)\.{1,2}(\/|$)/';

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
            'service' => ['required', Rule::in([AiService::OpenRouter->value])],
            'model' => ['required', 'string', 'max:120', 'regex:'.ChainSectionRequest::MODEL_ID_PATTERN, 'not_regex:'.self::DOT_SEGMENT_PATTERN],
            'reasoning_effort' => ['sometimes', 'nullable', 'string', 'max:16'],
        ];
    }
}
