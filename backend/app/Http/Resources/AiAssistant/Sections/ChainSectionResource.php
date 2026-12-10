<?php

declare(strict_types=1);

namespace App\Http\Resources\AiAssistant\Sections;

use App\Services\AiAssistant\Fallback\ChainPosition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Chain section: the positions in order, position 1 is the main model. */
class ChainSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['positions' => array_map(fn (ChainPosition $position): array => $position->toArray(), $this->resource)];
    }
}
