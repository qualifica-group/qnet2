<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\WorkOrderPhaseChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * WorkOrderPhaseChange shape (spec 0459 data_contract). `changedBy` must be
 * eager-loaded by the caller.
 *
 * @mixin WorkOrderPhaseChange
 */
class WorkOrderPhaseChangeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'work_order_id' => $this->work_order_id,
            'from_phase' => $this->from_phase?->value,
            'to_phase' => $this->to_phase->value,
            'changed_at' => $this->changed_at->toIso8601String(),
            'changed_by' => $this->changedBy === null
                ? null
                : ['id' => $this->changedBy->id, 'name' => $this->changedBy->name],
            'origin' => $this->origin->value,
        ];
    }
}
