<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Enums\AiService;
use App\Http\Requests\AiAssistant\Sections\ChainSectionRequest;
use App\Http\Resources\AiAssistant\Sections\ChainSectionResource;
use App\Models\AiAssistantSetting;
use App\Models\User;
use App\Services\AiAssistant\Catalog\ActiveServiceCatalog;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelProviderDescriptor;
use App\Services\AiAssistant\Catalog\OpenRouterProviderList;
use App\Services\AiAssistant\Fallback\ChainPosition;
use App\Services\AiAssistant\Fallback\FallbackChainService;
use App\Services\AiAssistant\Fallback\FallbackRejection;
use App\Services\AiAssistant\Fallback\InvalidFallbackChainException;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use App\Services\AiAssistant\Settings\AiReasoningLevel;
use Illuminate\Validation\ValidationException;

/**
 * The chain of models as one ordered list: position 1 is the main model (on the settings row), the others are the
 * reserves (their own table). Each position has its own reasoning level and provider. A refusal comes back by
 * position and nothing is saved.
 */
class ChainSettingsSection implements SettingsSection
{
    public function __construct(
        private readonly FallbackChainService $chain,
        private readonly ActiveServiceCatalog $catalog,
        private readonly OpenRouterProviderList $providers,
        private readonly AiOperatingParametersService $parameters,
        private readonly DirectModelPriceService $prices,
    ) {}

    public function key(): string
    {
        return 'chain';
    }

    public function requestClass(): string
    {
        return ChainSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return ChainSectionResource::class;
    }

    /**
     * @return list<ChainPosition>
     */
    public function read(AiAssistantSetting $row): mixed
    {
        // A service just changed leaves no main model: the chain is empty until one is chosen
        return $this->positions($row);
    }

    /**
     * @throws ValidationException when a position is refused
     */
    public function save(AiAssistantSetting $row, array $validated, User $actor): void
    {
        // Step 1: a level or provider left out follows the model, a model new to the chain gets the defaults
        $saved = [];
        foreach ($this->positions($row) as $position) {
            $saved[$position->modelId] = $position;
        }
        $positions = array_map(fn (array $input): ChainPosition => new ChainPosition(
            $input['model_id'],
            array_key_exists('reasoning_effort', $input) ? $input['reasoning_effort'] : ($saved[$input['model_id']] ?? null)?->reasoningEffort,
            array_key_exists('preferred_providers', $input) ? $input['preferred_providers'] : ($saved[$input['model_id']] ?? null)?->preferredProviders ?? [],
        ), array_values($validated['positions']));

        // Step 2: every position is a model of the service with a price, the chain fits the main model, level and provider fit each model
        $models = $this->catalog->models($row);
        $errors = $this->modelErrors($positions, $models) ?: $this->priceErrors($row, $positions) ?: $this->chainErrors($positions, $models);
        $errors = $errors ?: $this->settingErrors($row, $positions, $models, $saved);
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        // Step 3: every model of the chain fits in the turn duration at the model timeout
        $text = $this->parameters->chainViolation(count($positions));
        if ($text !== null) {
            throw ValidationException::withMessages(['positions' => $text]);
        }

        // Step 4: the main model on the row (saved by the caller), the reserves in their table
        $main = $positions[0];
        $row->fill(['model_id' => $main->modelId, 'reasoning_effort' => $main->reasoningEffort, 'preferred_providers' => $main->preferredProviders]);
        $this->chain->replacePositions(array_slice($positions, 1), $actor);
    }

    /**
     * @return list<ChainPosition>
     */
    private function positions(AiAssistantSetting $row): array
    {
        $main = $row->model_id === null || $row->model_id === '' ? [] : [new ChainPosition($row->model_id, $row->reasoning_effort, $row->preferred_providers ?? [])];

        return [...$main, ...$this->chain->reserves()];
    }

    /**
     * @param  list<ChainPosition>  $positions
     * @param  list<ModelDescriptor>  $models
     * @return array<string, string>
     */
    private function modelErrors(array $positions, array $models): array
    {
        $ids = array_map(fn (ModelDescriptor $model): string => $model->id, $models);
        $errors = [];
        foreach ($positions as $index => $position) {
            if (! in_array($position->modelId, $ids, true)) {
                $errors["positions.$index.model_id"] = __('ai_fallback.unknown_model');
            }
        }

        return $errors;
    }

    /**
     * A model of a direct service with no price in the public OpenRouter catalog cannot be chosen: the caps would depend on an unknown cost.
     *
     * @param  list<ChainPosition>  $positions
     * @return array<string, string>
     */
    private function priceErrors(AiAssistantSetting $row, array $positions): array
    {
        $ids = array_map(fn (ChainPosition $position): string => $position->modelId, $positions);
        $unavailable = $this->prices->unavailable($row->activeService(), $ids);
        $errors = [];
        foreach ($positions as $index => $position) {
            if (in_array($position->modelId, $unavailable, true)) {
                $errors["positions.$index.model_id"] = __('ai_fallback.price_missing', ['models' => $position->modelId]);
            }
        }

        return $errors;
    }

    /**
     * Duplicates and inputs, by the rules of the reserves with the main model as reference.
     *
     * @param  list<ChainPosition>  $positions
     * @param  list<ModelDescriptor>  $models
     * @return array<string, string>
     */
    private function chainErrors(array $positions, array $models): array
    {
        $byId = $this->byId($models);
        $reserveIds = array_map(fn (ChainPosition $position): string => $position->modelId, array_slice($positions, 1));

        try {
            $this->chain->check($byId[$positions[0]->modelId], $reserveIds, $models);
        } catch (InvalidFallbackChainException $exception) {
            return collect($exception->rejections)->mapWithKeys(
                // The rejections count the reserves from 1: the main model is the position before
                fn (FallbackRejection $rejection): array => ['positions.'.$rejection->position.'.model_id' => $rejection->message],
            )->all();
        }

        return [];
    }

    /**
     * @param  list<ChainPosition>  $positions
     * @param  list<ModelDescriptor>  $models
     * @param  array<string, ChainPosition>  $saved
     * @return array<string, string>
     */
    private function settingErrors(AiAssistantSetting $row, array $positions, array $models, array $saved): array
    {
        $byId = $this->byId($models);
        $errors = [];
        foreach ($positions as $index => $position) {
            $model = $byId[$position->modelId];
            if ($position->reasoningEffort !== null && AiReasoningLevel::sanitize($model, $position->reasoningEffort) === null) {
                $errors["positions.$index.reasoning_effort"] = __('ai_fallback.level_not_allowed', ['level' => $position->reasoningEffort]);
            }
            foreach ($this->providerErrors($row, $position, $saved[$position->modelId] ?? null) as $at => $error) {
                $errors["positions.$index.preferred_providers.$at"] = $error;
            }
        }

        return $errors;
    }

    /**
     * A new provider is one of those serving the model with the parameters of the position; one already saved (with the same
     * level) can stay and move without asking OpenRouter, even when it no longer qualifies.
     *
     * @return array<int, string> the error of each provider refused, by its place in the list
     */
    private function providerErrors(AiAssistantSetting $row, ChainPosition $position, ?ChainPosition $saved): array
    {
        $kept = $saved !== null && $saved->reasoningEffort === $position->reasoningEffort ? $saved->preferredProviders : [];
        $new = array_diff($position->preferredProviders, $kept);
        if ($new === []) {
            return [];
        }
        if ($row->activeService() !== AiService::OpenRouter) {
            return array_map(fn (): string => __('ai_fallback.provider_needs_openrouter'), $new);
        }

        $listing = $this->providers->forModel($position->modelId, (bool) $row->routing_zdr, (string) $row->routing_data_collection, (bool) $row->routing_require_parameters, $position->reasoningEffort);
        $tags = array_map(fn (ModelProviderDescriptor $provider): string => $provider->tag, $listing->providers);

        return array_map(fn (): string => __('ai_fallback.provider_not_available'), array_diff($new, $tags));
    }

    /**
     * @param  list<ModelDescriptor>  $models
     * @return array<string, ModelDescriptor>
     */
    private function byId(array $models): array
    {
        $byId = [];
        foreach ($models as $model) {
            $byId[$model->id] = $model;
        }

        return $byId;
    }
}
