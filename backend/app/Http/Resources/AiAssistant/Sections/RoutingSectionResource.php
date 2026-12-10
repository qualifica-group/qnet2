<?php

declare(strict_types=1);

namespace App\Http\Resources\AiAssistant\Sections;

use App\Models\AiAssistantSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Routing section.
 *
 * @mixin AiAssistantSetting
 */
class RoutingSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'zdr' => $this->routing_zdr,
            'data_collection' => $this->routing_data_collection,
            'require_parameters' => $this->routing_require_parameters,
        ];
    }
}
