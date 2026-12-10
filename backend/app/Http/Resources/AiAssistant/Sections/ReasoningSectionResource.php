<?php

declare(strict_types=1);

namespace App\Http\Resources\AiAssistant\Sections;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Reasoning section: the saved level, null for the default of the model. */
class ReasoningSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['reasoning_effort' => $this->resource];
    }
}
