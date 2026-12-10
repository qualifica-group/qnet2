<?php

declare(strict_types=1);

namespace App\Http\Resources\AiAssistant;

use App\Models\AiAssistantSetting;
use App\Services\AiAssistant\Settings\Sections\AiSettingsSections;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Settings of the assistant (spec 0433, ticket 03): the sections in page order, each shaped by its own
 * resource, plus who saved last. The fixed core of the instructions and the service keys never appear.
 *
 * @mixin AiAssistantSetting
 */
class AiAssistantSettingsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $saved = $this->updated_by_id !== null;
        $sections = [];

        foreach (app(AiSettingsSections::class)->all() as $section) {
            $resource = new ($section->resourceClass())($section->read($this->resource));
            // An empty section stays an object in the JSON, as the others
            $sections[$section->key()] = $resource->resolve($request) ?: new \stdClass;
        }

        return [
            'sections' => $sections,
            'updated_at' => $saved ? $this->updated_at : null,
            'updated_by' => $saved && $this->updatedBy !== null
                ? ['id' => $this->updatedBy->id, 'name' => $this->updatedBy->name]
                : null,
        ];
    }
}
