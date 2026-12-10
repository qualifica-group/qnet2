<?php

declare(strict_types=1);

namespace App\Http\Resources\AiAssistant\Sections;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Fallback section: the reserve model ids, first reserve first. */
class FallbacksSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['reserves' => $this->resource];
    }
}
