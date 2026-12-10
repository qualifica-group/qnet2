<?php

declare(strict_types=1);

namespace App\Http\Resources\AiAssistant\Sections;

use App\Models\AiAssistantSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Instructions section. The fixed core of the instructions never appears.
 *
 * @mixin AiAssistantSetting
 */
class InstructionsSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'instructions' => $this->instructions,
            'instructions_max_chars' => (int) config('ai-assistant.settings.instructions_max_chars'),
        ];
    }
}
