<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

use App\Models\AiFallbackModel;

/**
 * Validation of the chain of models: the positions in order, position 1 being the main model. A level or a provider
 * left out means "as saved for that model, else the default"; whether they fit the model is checked by the section.
 */
class ChainSectionRequest extends SettingsSectionRequest
{
    /** The shape of an OpenRouter id (`vendor/model`). */
    public const string MODEL_ID_PATTERN = '/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.:-]+$/';

    /** The shape of the id of a model of any service: the direct ones have no vendor part. */
    private const string SERVICE_MODEL_ID_PATTERN = '/^[A-Za-z0-9_.-]+(\/[A-Za-z0-9_.:-]+)?$/';

    /** Tags look like `deepinfra/fp8`; the value only travels in the JSON body of a request, never in a URL. */
    private const string PROVIDER_TAG_PATTERN = '/^[A-Za-z0-9_.:\/-]+$/';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'positions' => ['required', 'array', 'list', 'min:1', 'max:'.AiFallbackModel::CHAIN_MAX],
            'positions.*.model_id' => ['required', 'string', 'max:120', 'regex:'.self::SERVICE_MODEL_ID_PATTERN],
            'positions.*.reasoning_effort' => ['sometimes', 'nullable', 'string', 'max:16'],
            'positions.*.preferred_provider' => ['sometimes', 'nullable', 'string', 'max:120', 'regex:'.self::PROVIDER_TAG_PATTERN],
        ];
    }
}
