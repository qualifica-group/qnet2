<?php

declare(strict_types=1);

namespace App\Http\Resources\AiAssistant\Sections;

use App\Enums\AiService;
use App\Models\AiAssistantSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Model section: the main model and the service whose catalog the page shows (read only here).
 *
 * @mixin AiAssistantSetting
 */
class ModelSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'model_id' => $this->model_id,
            'service' => (AiService::tryFrom((string) $this->service) ?? AiService::OpenRouter)->value,
        ];
    }
}
