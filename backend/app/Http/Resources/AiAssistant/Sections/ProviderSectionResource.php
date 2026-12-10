<?php

declare(strict_types=1);

namespace App\Http\Resources\AiAssistant\Sections;

use App\Enums\AiService;
use App\Models\AiAssistantSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Provider section: the preference, plus what the list of providers depends on (service, saved model and
 * data collection criteria), so the page asks the catalog without reading other sections.
 *
 * @mixin AiAssistantSetting
 */
class ProviderSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'preferred_provider' => $this->preferred_provider,
            // A row just created has no `service` loaded: the column default (OpenRouter) applies
            'service' => AiService::tryFrom((string) $this->service)?->value ?? AiService::OpenRouter->value,
            'model_id' => $this->model_id,
            'zdr' => $this->routing_zdr,
            'data_collection' => $this->routing_data_collection,
        ];
    }
}
