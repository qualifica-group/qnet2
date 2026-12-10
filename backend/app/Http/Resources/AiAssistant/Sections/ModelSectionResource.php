<?php

declare(strict_types=1);

namespace App\Http\Resources\AiAssistant\Sections;

use App\Models\AiAssistantSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Model section.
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
        return ['model_id' => $this->model_id];
    }
}
