<?php

declare(strict_types=1);

use App\Enums\AttributeContext;
use App\Models\Attribute;
use App\Models\AttributeLayout;
use App\Models\WorkOrder;
use App\Services\WorkOrders\WorkOrderAssignmentDateAttributeMover;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

/**
 * Spec 0438, D-7 / AC-006: the migration moves the flexible "Data di
 * assegnazione" onto `work_orders.assignment_date` and deletes the two
 * flexible fields; a date already on the column always wins.
 */
uses(RefreshDatabase::class);

const ASSIGNMENT_DATE_MOVE_MIGRATION = 'migrations/2026_12_29_100100_move_assignment_date_attribute_to_work_orders.php';

beforeEach(function () {
    [$this->iso] = categoryTabAttribute(AttributeContext::WorkOrder, 'date', ['code' => 'iso_assignment_date']);
    [$this->oldIso] = categoryTabAttribute(AttributeContext::WorkOrder, 'date', ['code' => 'data_inizio_lavorazione']);
    $this->layout = AttributeLayout::factory()->create([
        'product_category_id' => $this->iso->id,
        'context' => AttributeContext::WorkOrder->value,
        'layout' => ['sections' => [['id' => 'focus', 'title' => 'Focus', 'rows' => [
            ['id' => 'row', 'items' => [['width' => 'half', 'attribute_code' => 'iso_work_hours'], ['width' => 'half', 'attribute_code' => 'iso_assignment_date']]],
        ]]]],
    ]);
});

/**
 * @param  array<string, mixed>  $overrides
 */
function assignmentMoveWorkOrder(array $overrides = []): WorkOrder
{
    $workOrder = WorkOrder::factory()->create();
    $workOrder->forceFill(['updated_at' => '2026-11-18 10:00:00', ...$overrides])->saveQuietly();

    return $workOrder;
}

function assignmentMoveMigration(): object
{
    return include database_path(ASSIGNMENT_DATE_MOVE_MIGRATION);
}

it('moves the flexible date onto the column, the current field first, quietly', function () {
    $current = assignmentMoveWorkOrder(['attribute_values' => ['iso_assignment_date' => '2026-11-11', 'data_inizio_lavorazione' => '2025-01-01', 'iso_work_hours' => 4]]);
    $legacy = assignmentMoveWorkOrder(['attribute_values' => ['data_inizio_lavorazione' => '2024-02-03']]);
    $kept = assignmentMoveWorkOrder(['assignment_date' => '2026-06-10', 'attribute_values' => ['data_inizio_lavorazione' => '2026-01-01']]);
    $invalid = assignmentMoveWorkOrder(['attribute_values' => ['iso_assignment_date' => '2026-02-30']]);
    Activity::query()->delete();

    assignmentMoveMigration()->up();

    $current = $current->fresh();
    expect($current->assignment_date->toDateString())->toBe('2026-11-11')
        ->and($current->attribute_values)->toBe(['iso_work_hours' => 4])
        ->and($current->updated_at->toDateTimeString())->toBe('2026-11-18 10:00:00')
        ->and($legacy->fresh()->assignment_date->toDateString())->toBe('2024-02-03')
        ->and($legacy->fresh()->attribute_values)->toBeNull()
        ->and($kept->fresh()->assignment_date->toDateString())->toBe('2026-06-10')
        ->and($invalid->fresh()->assignment_date)->toBeNull()
        ->and(Activity::query()->count())->toBe(0);
});

it('deletes the two flexible fields from categories, layouts and the catalogue', function () {
    assignmentMoveMigration()->up();

    $items = collect($this->layout->fresh()->layout['sections'][0]['rows'][0]['items'])->pluck('attribute_code')->all();

    expect(Attribute::query()->whereIn('code', WorkOrderAssignmentDateAttributeMover::ATTRIBUTE_CODES)->exists())->toBeFalse()
        ->and($this->iso->attributes()->count())->toBe(0)
        ->and($this->oldIso->attributes()->count())->toBe(0)
        ->and($items)->toBe(['iso_work_hours']);
});

it('changes nothing on a second run', function () {
    $workOrder = assignmentMoveWorkOrder(['attribute_values' => ['data_inizio_lavorazione' => '2024-02-03']]);

    assignmentMoveMigration()->up();
    assignmentMoveMigration()->up();

    expect($workOrder->fresh()->assignment_date->toDateString())->toBe('2024-02-03');
});

it('puts the dates back into the flexible values on rollback', function () {
    $workOrder = assignmentMoveWorkOrder(['attribute_values' => ['iso_work_hours' => 4], 'assignment_date' => '2025-05-05']);

    assignmentMoveMigration()->down();

    expect($workOrder->fresh()->assignment_date)->toBeNull()
        ->and($workOrder->fresh()->attribute_values)->toBe(['iso_work_hours' => 4, 'data_inizio_lavorazione' => '2025-05-05']);
});
