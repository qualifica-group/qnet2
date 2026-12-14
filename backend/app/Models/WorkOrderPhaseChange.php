<?php

namespace App\Models;

use App\Enums\WorkOrderPhaseChangeOrigin;
use App\Enums\WorkOrderWorkPhase;
use App\Models\Abstracts\BaseModel;
use Database\Factories\WorkOrderPhaseChangeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change of a commessa's working phase (spec 0459, D-1): `from_phase` null
 * is the commessa's birth. Written only by WorkOrderPhaseChangeRecorder and the
 * recoveries (keyed on `source_key`), never edited or deleted by hand.
 */
#[Fillable([
    'work_order_id',
    'from_phase',
    'to_phase',
    'changed_at',
    'changed_by',
    'origin',
    'source_key',
])]
class WorkOrderPhaseChange extends BaseModel
{
    /** @use HasFactory<WorkOrderPhaseChangeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_phase' => WorkOrderWorkPhase::class,
            'to_phase' => WorkOrderWorkPhase::class,
            'changed_at' => 'datetime',
            'origin' => WorkOrderPhaseChangeOrigin::class,
        ];
    }

    /** @return BelongsTo<WorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    /** @return BelongsTo<User, $this> */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
