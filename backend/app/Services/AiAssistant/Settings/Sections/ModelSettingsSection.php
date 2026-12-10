<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Enums\AiService;
use App\Http\Requests\AiAssistant\Sections\ModelSectionRequest;
use App\Http\Resources\AiAssistant\Sections\ModelSectionResource;
use App\Models\AiAssistantSetting;
use App\Models\User;
use App\Services\AiAssistant\Catalog\ModelCatalogs;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Fallback\FallbackChainService;
use App\Services\AiAssistant\Fallback\InvalidFallbackChainException;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use App\Services\AiAssistant\Settings\AiReasoningLevel;
use Illuminate\Validation\ValidationException;

/** The main model of the assistant. */
class ModelSettingsSection extends RowSettingsSection
{
    public function __construct(
        private readonly ModelCatalogs $catalogs,
        private readonly FallbackChainService $chain,
        private readonly DirectModelPriceService $prices,
    ) {}

    public function key(): string
    {
        return 'model';
    }

    public function requestClass(): string
    {
        return ModelSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return ModelSectionResource::class;
    }

    /**
     * A new main model is one of the models of the service in force; the reasoning level saved for the old one
     * is kept only if the new one takes it.
     *
     * @throws ValidationException when the model is not in the list of the service
     * @throws ModelCatalogUnavailableException when the service cannot confirm the model
     */
    public function save(AiAssistantSetting $row, array $validated, User $actor): void
    {
        // A saved model is kept as is, so the switch of the general section still works while the service is down
        if (isset($validated['model_id']) && $validated['model_id'] !== $row->model_id) {
            $service = AiService::from($row->service ?? AiService::OpenRouter->value);
            $catalog = $this->catalogs->for($service);
            $model = $catalog->find($validated['model_id']);
            if ($model === null) {
                throw ValidationException::withMessages(['model_id' => __('The selected model is not available.')]);
            }
            $this->assertFits($service, $model, $catalog->models());
            $validated['reasoning_effort'] = AiReasoningLevel::sanitize($model, $row->reasoning_effort);
        }

        parent::save($row, $validated, $actor);
    }

    /**
     * The new main model has a saved price on a direct service, and the reserves already saved still fit it:
     * a refusal names the position of the first one that does not, and nothing is changed.
     *
     * @param  list<ModelDescriptor>  $models  the models of the service
     *
     * @throws ValidationException
     */
    private function assertFits(AiService $service, ModelDescriptor $model, array $models): void
    {
        if ($this->prices->unavailable($service, [$model->id]) !== []) {
            throw ValidationException::withMessages(['model_id' => __('ai_fallback.price_missing', ['models' => $model->id])]);
        }

        try {
            $this->chain->check($model, $this->chain->reserveIds(), $models);
        } catch (InvalidFallbackChainException $exception) {
            $first = $exception->rejections[0];
            throw ValidationException::withMessages(['model_id' => __('ai_fallback.reserve_conflict', ['position' => $first->position, 'reason' => $first->message])]);
        }
    }

    protected function columns(array $validated): array
    {
        return $validated;
    }
}
