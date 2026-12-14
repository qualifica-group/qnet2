<?php

declare(strict_types=1);

use App\Enums\MigrationStatus;
use App\Enums\WorkOrderWorkPhase;
use App\Models\MigrationRun;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPhaseChange;
use Database\Seeders\QualificaWorkOrderPhaseHistorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * Spec 0459, D-8/D-10, AC-009: the one-shot seeder fills the phase history from
 * the qnet-2 activity log, then from the legacy. The fixtures mirror the legacy
 * contract of GET /api/v2/migration/work-order-phase-changes: one item per order,
 * `{ id, changes: [{ source_key, from_phase, to_phase, changed_at, causer_old_id, origin }], skipped }`.
 */

uses(RefreshDatabase::class);

/** A migrated commessa, without the activity its creation logged: untouched in qnet-2. */
function phaseSeederWorkOrder(int $legacyId): WorkOrder
{
    $workOrder = WorkOrder::factory()->create(['old_id' => $legacyId]);
    DB::table('activity_log')->delete();

    return $workOrder;
}

/**
 * @return array<string, mixed>
 */
function phaseSeederChange(string $key, ?string $from, string $to, string $at, string $origin = 'legacy_log', ?int $causer = null): array
{
    return ['source_key' => $key, 'from_phase' => $from, 'to_phase' => $to, 'changed_at' => $at, 'causer_old_id' => $causer, 'origin' => $origin];
}

/**
 * @param  list<array<string, mixed>>  $legacyItems
 */
function runPhaseHistorySeeder(array $legacyItems): void
{
    fakeLegacyRealign('work-order-phase-changes', [], [], $legacyItems);

    test()->seed(QualificaWorkOrderPhaseHistorySeeder::class);
}

/**
 * @return array<int, array{key: string, to: string, at: string, by: ?int, origin: string}>
 */
function phaseSeederRows(WorkOrder $workOrder): array
{
    return WorkOrderPhaseChange::query()->where('work_order_id', $workOrder->id)->orderBy('changed_at')->get()
        ->map(fn (WorkOrderPhaseChange $change): array => [
            'key' => (string) $change->source_key,
            'to' => $change->to_phase->value,
            'at' => $change->changed_at->toDateTimeString(),
            'by' => $change->changed_by,
            'origin' => $change->origin->value,
        ])->all();
}

it('writes the legacy changes as they come, the author resolved by old_id, and twice changes nothing', function () {
    $workOrder = phaseSeederWorkOrder(500);
    $author = User::factory()->create(['old_id' => 61]);
    $record = ['id' => 500, 'skipped' => [], 'changes' => [
        phaseSeederChange('legacy-date:500:born', null, 'to_plan', '2022-07-11 00:00:00', 'legacy_date'),
        phaseSeederChange('legacy-log:900', 'to_plan', 'in_progress', '2024-10-14 08:30:00', causer: 61),
        phaseSeederChange('legacy-date:500:completed', 'in_progress', 'completed', '2024-12-13 00:00:00', 'legacy_date', 999),
    ]];

    runPhaseHistorySeeder([$record]);
    runPhaseHistorySeeder([$record]);

    expect(phaseSeederRows($workOrder))->toBe([
        ['key' => 'legacy-date:500:born', 'to' => 'to_plan', 'at' => '2022-07-11 00:00:00', 'by' => null, 'origin' => 'legacy_date'],
        ['key' => 'legacy-log:900', 'to' => 'in_progress', 'at' => '2024-10-14 08:30:00', 'by' => $author->id, 'origin' => 'legacy_log'],
        ['key' => 'legacy-date:500:completed', 'to' => 'completed', 'at' => '2024-12-13 00:00:00', 'by' => null, 'origin' => 'legacy_date'],
    ]);
});

it('D-10: keeps the legacy changes before the first qnet-2 activity, then resumes qnet-2 from where they left it', function () {
    $workOrder = phaseSeederWorkOrder(501);
    $log = fn (string $at, array $old, array $new, string $description = 'updated'): int => DB::table('activity_log')->insertGetId([
        'log_name' => 'work_orders', 'description' => $description, 'event' => 'updated',
        'subject_type' => $workOrder->getMorphClass(), 'subject_id' => $workOrder->id,
        'properties' => json_encode(['old' => $old, 'attributes' => $new]),
        'created_at' => $at, 'updated_at' => $at,
    ]);
    // In progress in the legacy, still without Responsabili in qnet-2: adding one starts nothing.
    $log('2026-11-10 15:00:00', ['supervisors' => []], ['supervisors' => [7]], 'People and request fields change');
    $closed = $log('2026-11-25 09:00:00', ['is_force_closed' => false], ['is_force_closed' => true, 'force_close_reason' => 'Fatto']);
    $workOrder->forceFill(['is_force_closed' => true, 'work_phase' => 'completed'])->saveQuietly();

    runPhaseHistorySeeder([['id' => 501, 'skipped' => [], 'changes' => [
        phaseSeederChange('legacy-date:501:born', null, 'to_plan', '2026-01-05 00:00:00', 'legacy_date'),
        phaseSeederChange('legacy-date:501:in_progress', 'to_plan', 'in_progress', '2026-03-02 00:00:00', 'legacy_date'),
        phaseSeederChange('legacy-log:902', 'in_progress', 'cancelled', '2026-11-20 08:00:00'),
    ]]]);

    expect(array_column(phaseSeederRows($workOrder), 'key'))->toBe(['legacy-date:501:born', 'legacy-date:501:in_progress', "recovered:{$closed}"])
        ->and(WorkOrderPhaseChange::query()->where('source_key', "recovered:{$closed}")->value('from_phase'))->toBe(WorkOrderWorkPhase::InProgress);
});

it('D-10: drops the legacy changes made after the last work-order migration, which never reached qnet-2', function () {
    $workOrder = phaseSeederWorkOrder(502);
    $run = MigrationRun::query()->create(['source' => 'work-orders', 'user_id' => User::factory()->create()->id, 'status' => MigrationStatus::Completed->value]);
    $run->forceFill(['updated_at' => '2026-11-10 14:19:05'])->saveQuietly();

    runPhaseHistorySeeder([['id' => 502, 'skipped' => [], 'changes' => [
        phaseSeederChange('legacy-date:502:born', null, 'to_plan', '2026-01-05 00:00:00', 'legacy_date'),
        phaseSeederChange('legacy-log:903', 'to_plan', 'in_progress', '2026-11-10 14:19:04'),
        phaseSeederChange('legacy-log:904', 'in_progress', 'completed', '2026-12-12 09:00:00'),
    ]]]);

    expect(array_column(phaseSeederRows($workOrder), 'key'))->toBe(['legacy-date:502:born', 'legacy-log:903']);
});

it('skips a commessa the legacy does not send, and reports the legacy reasons and the invalid changes, never repairing them', function () {
    $workOrder = phaseSeederWorkOrder(502);
    $notMigrated = phaseSeederWorkOrder(503);

    fakeLegacyRealign('work-order-phase-changes', [], [], [
        ['id' => 77, 'skipped' => [], 'changes' => [phaseSeederChange('legacy-date:77:born', null, 'to_plan', '2024-01-01 00:00:00', 'legacy_date')]],
        ['id' => 502, 'skipped' => ['disdetta senza data nel legacy'], 'changes' => [
            phaseSeederChange('legacy-log:903', 'to_plan', 'finished', '2024-01-02 08:00:00'),
            phaseSeederChange('legacy-log:904', 'to_plan', 'in_progress', '02/01/2024'),
            phaseSeederChange('legacy-log:905', 'to_plan', 'in_progress', '2024-01-03 08:00:00', 'app'),
        ]],
    ]);

    $this->artisan('db:seed', ['--class' => QualificaWorkOrderPhaseHistorySeeder::class, '--force' => true])
        ->expectsOutputToContain('4 passaggi senza data o non validi')
        ->expectsOutputToContain('disdetta senza data nel legacy')
        ->assertSuccessful();

    expect(phaseSeederRows($workOrder))->toBe([])
        ->and(phaseSeederRows($notMigrated))->toBe([])
        ->and(WorkOrderPhaseChange::query()->count())->toBe(0);
});
