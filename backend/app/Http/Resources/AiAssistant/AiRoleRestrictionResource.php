<?php

declare(strict_types=1);

namespace App\Http\Resources\AiAssistant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One role of the restrictions list (spec 0457): the service already shapes the row. */
class AiRoleRestrictionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return $this->resource;
    }
}
