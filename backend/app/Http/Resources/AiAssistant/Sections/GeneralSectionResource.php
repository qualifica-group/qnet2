<?php

declare(strict_types=1);

namespace App\Http\Resources\AiAssistant\Sections;

use App\Models\AiAssistantSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * General section.
 *
 * @mixin AiAssistantSetting
 */
class GeneralSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'enabled' => $this->enabled,
            'spend_cap_person_usd' => $this->spend_cap_person_usd,
            'spend_cap_total_usd' => $this->spend_cap_total_usd,
        ];
    }
}
