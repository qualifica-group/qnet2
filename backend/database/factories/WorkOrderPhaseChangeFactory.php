<?php

namespace Database\Factories;

use App\Enums\WorkOrderPhaseChangeOrigin;
use App\Enums\WorkOrderWorkPhase;
use App\Models\WorkOrder;
use App\Models\WorkOrderPhaseChange;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrderPhaseChange>
 */
class WorkOrderPhaseChangeFactory extends Factory
{
    protected $model = WorkOrderPhaseChange::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'from_phase' => WorkOrderWorkPhase::ToPlan,
            'to_phase' => WorkOrderWorkPhase::InProgress,
            'changed_at' => now(),
            'changed_by' => null,
            'origin' => WorkOrderPhaseChangeOrigin::App,
        ];
    }
}
