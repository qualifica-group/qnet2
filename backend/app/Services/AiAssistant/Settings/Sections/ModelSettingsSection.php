<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\ModelSectionRequest;
use App\Http\Resources\AiAssistant\Sections\ModelSectionResource;
use App\Models\AiAssistantSetting;
use App\Models\User;
use App\Services\AiAssistant\Settings\OpenRouterCatalog;
use App\Services\AiAssistant\Settings\OpenRouterCatalogUnavailableException;
use Illuminate\Validation\ValidationException;

/** The main model of the assistant. */
class ModelSettingsSection extends RowSettingsSection
{
    public function __construct(private readonly OpenRouterCatalog $catalog) {}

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
     * @throws ValidationException when the model is not in the filtered OpenRouter list
     * @throws OpenRouterCatalogUnavailableException when OpenRouter cannot confirm the model
     */
    public function save(AiAssistantSetting $row, array $validated, User $actor): void
    {
        // A saved model is kept as is, so the switch of the general section still works while OpenRouter is down
        if (isset($validated['model_id']) && $validated['model_id'] !== $row->model_id && ! $this->catalog->has($validated['model_id'])) {
            throw ValidationException::withMessages(['model_id' => __('The selected model is not available.')]);
        }

        parent::save($row, $validated, $actor);
    }

    protected function columns(array $validated): array
    {
        return $validated;
    }
}
