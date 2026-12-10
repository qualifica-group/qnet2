<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

use App\Models\AiFallbackModel;

/**
 * Validation of the chain of models: the positions in order, position 1 being the main model. A level or the providers
 * left out mean "as saved for that model, else the default"; whether they fit the model is checked by the section.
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
        $max = (int) config('ai-assistant.settings.preferred_providers_max');

        return [
            'positions' => ['required', 'array', 'list', 'min:1', 'max:'.AiFallbackModel::CHAIN_MAX],
            'positions.*.model_id' => ['required', 'string', 'max:120', 'regex:'.self::SERVICE_MODEL_ID_PATTERN],
            'positions.*.reasoning_effort' => ['sometimes', 'nullable', 'string', 'max:16'],
            'positions.*.preferred_providers' => ['sometimes', 'array', 'list', 'max:'.$max],
        ] + $this->providerRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'positions.*.preferred_providers.max' => __('ai_fallback.provider_too_many', ['max' => config('ai-assistant.settings.preferred_providers_max')]),
            'positions.*.preferred_providers.*.distinct' => __('ai_fallback.provider_duplicate'),
        ];
    }

    /**
     * One rule set for the tags of each list: `distinct` on a shared wildcard would compare the providers of every position, and a provider can repeat across models.
     *
     * @return array<string, array<int, string>>
     */
    private function providerRules(): array
    {
        $positions = $this->input('positions');
        $rules = [];
        foreach (is_array($positions) ? array_keys($positions) : [] as $index) {
            $rules["positions.$index.preferred_providers.*"] = ['string', 'distinct', 'max:120', 'regex:'.self::PROVIDER_TAG_PATTERN];
        }

        return $rules;
    }
}
