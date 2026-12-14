<?php

declare(strict_types=1);

use App\Enums\WorkOrderPhaseChangeOrigin;
use App\Enums\WorkOrderWorkPhase;
use App\Models\Contract;
use App\Models\ContractStatus;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPhaseChange;
use App\Models\WorkOrderWorkflowStatus;
use App\Services\WorkOrders\PhaseRecovery\WorkOrderPhaseRecovery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

// Spec 0459 (delivery 2), AC-008: the phase history rebuilt from the qnet-2 activity log (D-7),
// step 1 of QualificaWorkOrderPhaseHistorySeeder.

uses(RefreshDatabase::class);

/**
 * A commessa with its current state, with the activity log its creation wrote wiped:
 * each test writes the entries it replays.
 */
function recoveryWorkOrder(WorkOrderWorkPhase $phase, array $attributes = [], bool $legacy = true): WorkOrder
{
    $workOrder = WorkOrder::factory()->create(['old_id' => $legacy ? random_int(1000, 99999) : null, ...$attributes]);
    $workOrder->forceFill(['work_phase' => $phase])->save();
    DB::table('activity_log')->delete();

    return $workOrder;
}

/**
 * @param  array<string, mixed>  $old
 * @param  array<string, mixed>  $new
 */
function recoveryEntry(WorkOrder|Contract $subject, string $at, array $old, array $new, string $description = 'updated', string $event = 'updated', ?User $causer = null): int
{
    return DB::table('activity_log')->insertGetId([
        'log_name' => $subject->getTable(),
        'description' => $description,
        'subject_type' => $subject->getMorphClass(),
        'subject_id' => $subject->getKey(),
        'event' => $event,
        'causer_type' => $causer === null ? null : $causer->getMorphClass(),
        'causer_id' => $causer?->id,
        'properties' => json_encode($old === [] ? ['attributes' => $new] : ['old' => $old, 'attributes' => $new]),
        'created_at' => $at,
        'updated_at' => $at,
    ]);
}

function recoverPhaseHistory(): void
{
    app(WorkOrderPhaseRecovery::class)->handle();
}

function recoveryStatusId(string $systemKey): int
{
    return (int) WorkOrderWorkflowStatus::query()->where('system_key', $systemKey)->value('id');
}

/**
 * @return array<int, array{from: ?string, to: string, at: string}>
 */
function recoveredRows(WorkOrder $workOrder): array
{
    return WorkOrderPhaseChange::query()->where('work_order_id', $workOrder->id)->orderBy('changed_at')->orderBy('id')->get()
        ->map(fn (WorkOrderPhaseChange $change): array => [
            'from' => $change->from_phase?->value,
            'to' => $change->to_phase->value,
            'at' => $change->changed_at->toDateTimeString(),
        ])->all();
}

it('rebuilds the birth of a commessa born in qnet-2 and its start with a Responsabile, never the birth of a legacy one', function () {
    $author = User::factory()->create();
    $born = recoveryWorkOrder(WorkOrderWorkPhase::InProgress, legacy: false);
    $born->supervisors()->attach(User::factory()->create()->id);
    $legacy = recoveryWorkOrder(WorkOrderWorkPhase::ToPlan);
    recoveryEntry($born, '2026-11-10 09:00:00', [], ['is_force_closed' => false], 'created', 'created', $author);
    recoveryEntry($legacy, '2026-11-10 09:00:00', [], ['is_force_closed' => false], 'created', 'created');

    recoverPhaseHistory();

    expect(recoveredRows($born))->toBe([
        ['from' => null, 'to' => 'to_plan', 'at' => '2026-11-10 09:00:00'],
        ['from' => 'to_plan', 'to' => 'in_progress', 'at' => '2026-11-10 09:00:00'],
    ])->and(WorkOrderPhaseChange::query()->where('work_order_id', $born->id)->pluck('changed_by')->unique()->all())->toBe([$author->id])
        ->and(WorkOrderPhaseChange::query()->pluck('origin')->unique()->all())->toBe([WorkOrderPhaseChangeOrigin::Recovered])
        ->and(recoveredRows($legacy))->toBe([]);
});

it('starts the work of a legacy commessa when its first Responsabile arrives, not while it is closed', function () {
    $open = recoveryWorkOrder(WorkOrderWorkPhase::InProgress);
    $closed = recoveryWorkOrder(WorkOrderWorkPhase::Completed, ['is_force_closed' => true]);
    foreach ([$open, $closed] as $workOrder) {
        recoveryEntry($workOrder, '2026-11-20 10:00:00', ['supervisors' => []], ['supervisors' => [7]], 'People and request fields change');
    }

    recoverPhaseHistory();

    expect(recoveredRows($open))->toBe([['from' => 'to_plan', 'to' => 'in_progress', 'at' => '2026-11-20 10:00:00']])
        ->and(recoveredRows($closed))->toBe([]);
});

it('closes on the "Stato lavorazione" logged with the closure, the last closure ending on the current phase', function () {
    $workOrder = recoveryWorkOrder(WorkOrderWorkPhase::Cancelled, ['is_force_closed' => true]);
    recoveryEntry($workOrder, '2026-11-11 08:00:00', ['supervisors' => []], ['supervisors' => [7]], 'People and request fields change');
    recoveryEntry($workOrder, '2026-11-12 09:00:00', ['is_force_closed' => false], ['is_force_closed' => true, 'force_close_reason' => 'Fatto']);
    recoveryEntry($workOrder, '2026-11-12 09:00:01', ['work_order_workflow_status_id' => recoveryStatusId('open')], ['work_order_workflow_status_id' => recoveryStatusId('completed')], 'Work order working status change');
    recoveryEntry($workOrder, '2026-11-13 09:00:00', ['is_force_closed' => true], ['is_force_closed' => false]);
    recoveryEntry($workOrder, '2026-11-14 09:00:00', ['is_force_closed' => false], ['is_force_closed' => true, 'force_close_reason' => 'Rinuncia']);

    recoverPhaseHistory();

    expect(recoveredRows($workOrder))->toBe([
        ['from' => 'to_plan', 'to' => 'in_progress', 'at' => '2026-11-11 08:00:00'],
        ['from' => 'in_progress', 'to' => 'completed', 'at' => '2026-11-12 09:00:00'],
        ['from' => 'completed', 'to' => 'in_progress', 'at' => '2026-11-13 09:00:00'],
        ['from' => 'in_progress', 'to' => 'cancelled', 'at' => '2026-11-14 09:00:00'],
    ]);
});

it('reads a contract termination and its reactivation off the forced closures they wrote', function () {
    $workOrder = recoveryWorkOrder(WorkOrderWorkPhase::InProgress);
    recoveryEntry($workOrder, '2026-11-20 10:00:00', ['supervisors' => []], ['supervisors' => [7]], 'People and request fields change');
    recoveryEntry($workOrder, '2026-11-25 10:00:00', ['is_force_closed' => false, 'force_close_reason' => null], ['is_force_closed' => true, 'force_close_reason' => 'Contratto disdetto']);
    recoveryEntry($workOrder, '2026-11-28 10:00:00', ['is_force_closed' => true, 'force_close_reason' => 'Contratto disdetto'], ['is_force_closed' => false, 'force_close_reason' => null]);

    recoverPhaseHistory();

    expect(array_column(recoveredRows($workOrder), 'to'))->toBe(['in_progress', 'terminated', 'in_progress'])
        ->and(recoveredRows($workOrder)[1]['from'])->toBe('in_progress');
});

it('cancels the commesse a cancelled contract met already completed', function () {
    $contract = Contract::factory()->create();
    $workOrder = recoveryWorkOrder(WorkOrderWorkPhase::Cancelled, ['quote_id' => $contract->quote_id, 'is_force_closed' => true]);
    $workOrder->forceFill(['work_order_workflow_status_id' => recoveryStatusId('completed')])->save();
    DB::table('activity_log')->delete();
    $cancelled = ContractStatus::query()->where('system_key', 'cancelled')->value('id');
    recoveryEntry($contract, '2026-12-01 09:00:00', ['contract_status_id' => 1], ['contract_status_id' => $cancelled]);

    recoverPhaseHistory();

    expect(recoveredRows($workOrder))->toBe([['from' => 'completed', 'to' => 'cancelled', 'at' => '2026-12-01 09:00:00']]);
});

it('stops at the first live-recorded change and writes nothing twice', function () {
    $workOrder = recoveryWorkOrder(WorkOrderWorkPhase::InProgress);
    recoveryEntry($workOrder, '2026-11-20 10:00:00', ['supervisors' => []], ['supervisors' => [7]], 'People and request fields change');
    recoveryEntry($workOrder, '2026-12-20 10:00:00', ['is_force_closed' => false], ['is_force_closed' => true, 'force_close_reason' => 'Fatto']);
    WorkOrderPhaseChange::factory()->create(['work_order_id' => WorkOrder::factory()->create(['old_id' => 1])->id, 'changed_at' => '2026-12-15 00:00:00']);

    $first = app(WorkOrderPhaseRecovery::class)->handle();
    $second = app(WorkOrderPhaseRecovery::class)->handle();

    expect($first['written'])->toBe(1)->and($second['written'])->toBe(0)
        ->and(recoveredRows($workOrder))->toBe([['from' => 'to_plan', 'to' => 'in_progress', 'at' => '2026-11-20 10:00:00']]);
});
