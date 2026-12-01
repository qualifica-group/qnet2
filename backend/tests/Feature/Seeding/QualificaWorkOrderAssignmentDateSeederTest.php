<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\WorkOrder;
use App\Support\PeopleChangeLog;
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

/**
 * A people-log entry changing the Responsabili of the commessa, at the given UTC time.
 *
 * @param  list<int>  $before
 * @param  list<int>  $after
 */
function logSupervisorChange(WorkOrder $workOrder, array $before, array $after, string $at): void
{
    $activity = activity('work_orders')
        ->performedOn($workOrder)
        ->event('updated')
        ->withProperties(['attributes' => ['supervisors' => $after], 'old' => ['supervisors' => $before]])
        ->log(PeopleChangeLog::DESCRIPTION);
    $activity->forceFill(['created_at' => $at])->save();
}

/**
 * A commessa born in qnet-2 at the given UTC time, with Responsabili.
 *
 * @param  list<int>  $supervisorIds
 */
function qnetBornWorkOrder(string $createdAt, array $supervisorIds): WorkOrder
{
    $workOrder = assignmentSeederWorkOrder(['old_id' => null, 'created_at' => $createdAt]);
    $workOrder->supervisors()->sync($supervisorIds);

    return $workOrder;
}

it('dates a commessa born in qnet-2 with its Responsabili to its creation, the office day', function () {
    // 23:30 UTC on Nov 13 is already Nov 14 in the office.
    $workOrder = qnetBornWorkOrder('2026-11-13 23:30:00', [User::factory()->create()->id]);
    $removedOnly = qnetBornWorkOrder('2026-11-10 09:00:00', [User::factory()->create()->id]);
    logSupervisorChange($removedOnly, [$removedOnly->supervisors()->value('users.id'), 999], [$removedOnly->supervisors()->value('users.id')], '2026-11-20 09:00:00');

    runAssignmentDateSeeder();

    expect($workOrder->fresh()->assignment_date->toDateString())->toBe('2026-11-14')
        ->and($workOrder->fresh()->updated_at->toDateTimeString())->toBe('2026-11-18 10:00:00')
        ->and($removedOnly->fresh()->assignment_date->toDateString())->toBe('2026-11-10');
});

it('dates it to the last Responsabile added, as the automation', function () {
    [$first, $second] = User::factory()->count(2)->create()->pluck('id')->all();
    $bornWith = qnetBornWorkOrder('2026-11-10 09:00:00', [$first, $second]);
    logSupervisorChange($bornWith, [$first], [$first, $second], '2026-11-20 09:00:00');
    $bornWithout = qnetBornWorkOrder('2026-11-10 09:00:00', [$first]);
    logSupervisorChange($bornWithout, [], [$first], '2026-11-17 09:00:00');

    runAssignmentDateSeeder();

    expect($bornWith->fresh()->assignment_date->toDateString())->toBe('2026-11-20')
        ->and($bornWithout->fresh()->assignment_date->toDateString())->toBe('2026-11-17');
});

it('takes the qnet-2 addition on a migrated commessa before the legacy date, and leaves one without Responsabili alone', function () {
    $user = User::factory()->create()->id;
    $migrated = assignmentSeederWorkOrder(['old_id' => 60]);
    $migrated->supervisors()->sync([$user]);
    logSupervisorChange($migrated, [], [$user], '2026-11-12 09:00:00');
    $legacyOnly = assignmentSeederWorkOrder(['old_id' => 61]);
    $legacyOnly->supervisors()->sync([$user]);
    $noSupervisors = assignmentSeederWorkOrder(['old_id' => null, 'created_at' => '2026-11-10 09:00:00']);

    runAssignmentDateSeeder([
        ['id' => 60, 'assignment_date' => '2025-01-01'],
        ['id' => 61, 'assignment_date' => '2025-02-02'],
    ]);

    expect($migrated->fresh()->assignment_date->toDateString())->toBe('2026-11-12')
        ->and($legacyOnly->fresh()->assignment_date->toDateString())->toBe('2025-02-02')
        ->and($noSupervisors->fresh()->assignment_date)->toBeNull();
});
