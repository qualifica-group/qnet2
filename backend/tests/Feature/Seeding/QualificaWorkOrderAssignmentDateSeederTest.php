<?php

declare(strict_types=1);

use App\Models\WorkOrder;
use Database\Seeders\QualificaWorkOrderAssignmentDateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

/**
 * Spec 0438, D-7 / AC-006: after the migration, the dates only the legacy has
 * are recovered on the commesse still without one; a date there always wins.
 */
uses(RefreshDatabase::class);

/**
 * A commessa with its legacy id and an old last change.
 *
 * @param  array<string, mixed>  $overrides
 */
function assignmentSeederWorkOrder(array $overrides = []): WorkOrder
{
    $workOrder = WorkOrder::factory()->create();
    $workOrder->forceFill(['updated_at' => '2026-11-18 10:00:00', ...$overrides])->saveQuietly();

    return $workOrder;
}

/**
 * @param  list<array<string, mixed>>  $legacyItems  what `migration/work-orders` answers
 */
function runAssignmentDateSeeder(array $legacyItems = []): void
{
    fakeLegacyRealign('work-orders', [], [], $legacyItems);

    test()->seed(QualificaWorkOrderAssignmentDateSeeder::class);
}

it('recovers the legacy date only where the commessa has none, quietly', function () {
    $missing = assignmentSeederWorkOrder(['old_id' => 70]);
    $kept = assignmentSeederWorkOrder(['old_id' => 71, 'assignment_date' => '2026-06-10']);
    $emptyInLegacy = assignmentSeederWorkOrder(['old_id' => 73]);
    $notMigrated = assignmentSeederWorkOrder();
    Activity::query()->delete();

    runAssignmentDateSeeder([
        ['id' => 70, 'assignment_date' => '2025-02-27'],
        ['id' => 71, 'assignment_date' => '2026-11-03'],
        ['id' => 73, 'assignment_date' => null],
    ]);

    expect($missing->fresh()->assignment_date->toDateString())->toBe('2025-02-27')
        ->and($missing->fresh()->updated_at->toDateTimeString())->toBe('2026-11-18 10:00:00')
        ->and($kept->fresh()->assignment_date->toDateString())->toBe('2026-06-10')
        ->and($emptyInLegacy->fresh()->assignment_date)->toBeNull()
        ->and($notMigrated->fresh()->assignment_date)->toBeNull()
        ->and(Activity::query()->count())->toBe(0);
});

it('skips a legacy value that is not a calendar date', function () {
    $workOrder = assignmentSeederWorkOrder(['old_id' => 80]);

    runAssignmentDateSeeder([['id' => 80, 'assignment_date' => 'domani']]);

    expect($workOrder->fresh()->assignment_date)->toBeNull();
});

it('changes nothing when run again', function () {
    $workOrder = assignmentSeederWorkOrder(['old_id' => 90]);

    runAssignmentDateSeeder([['id' => 90, 'assignment_date' => '2025-05-05']]);
    runAssignmentDateSeeder([['id' => 90, 'assignment_date' => '2024-01-01']]);

    expect($workOrder->fresh()->assignment_date->toDateString())->toBe('2025-05-05');
});

it('corrects the four impossible years, only while the wrong date is still there', function () {
    $typo = assignmentSeederWorkOrder(['old_id' => 500, 'assignment_date' => '0024-10-14']);
    $alreadyFixed = assignmentSeederWorkOrder(['old_id' => 7216, 'assignment_date' => '2026-05-08']);

    runAssignmentDateSeeder();

    expect($typo->fresh()->assignment_date->toDateString())->toBe('2024-10-14')
        ->and($typo->fresh()->updated_at->toDateTimeString())->toBe('2026-11-18 10:00:00')
        ->and($alreadyFixed->fresh()->assignment_date->toDateString())->toBe('2026-05-08');
});
