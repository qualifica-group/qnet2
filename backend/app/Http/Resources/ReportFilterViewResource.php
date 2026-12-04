<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\FilterViewVisibility;
use App\Models\ReportFilterView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A saved statistics filter (spec 0454 data_contract `ReportFilterView`).
 *
 * @mixin ReportFilterView
 */
class ReportFilterViewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $owned = $this->user_id === $request->user()?->id;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'filters' => [
                'category_keys' => array_values($this->filters['category_keys'] ?? []),
                'row_mode' => $this->filters['row_mode'] ?? null,
                'operator_keys' => $this->filters['operator_keys'] ?? null,
                'site_keys' => $this->filters['site_keys'] ?? null,
            ],
            'visibility' => $this->visibility->value,
            'owned' => $owned,
            // Display name only, and only for another user's shared filter.
            'owner_name' => (! $owned && $this->visibility === FilterViewVisibility::Shared)
                ? $this->user->name
                : null,
        ];
    }
}
