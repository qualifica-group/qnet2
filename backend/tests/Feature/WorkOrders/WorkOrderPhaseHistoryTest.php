<?php

declare(strict_types=1);

use App\Enums\WorkOrderPhaseChangeOrigin;
use App\Enums\WorkOrderWorkPhase;
use App\Models\BusinessFunction;
use App\Models\Contract;
use App\Models\ContractStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPhaseChange;
use App\Services\WorkOrders\WorkOrderPhaseChangeRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

// Spec 0459 (delivery 1): the phase history of the commesse (AC-001..AC-006).

uses(RefreshDatabase::class);

/**
 * @return array<int, array{from: ?string, to: string, origin: string, by: ?int}>
 */
function phaseHistoryOf(WorkOrder $workOrder): array
{
    return WorkOrderPhaseChange::query()->where('work_order_id', $workOrder->id)->orderBy('id')->get()
        ->map(fn (WorkOrderPhaseChange $change): array => [
            'from' => $change->from_phase?->value,
            'to' => $change->to_phase->value,
            'origin' => $change->origin->value,
            'by' => $change->changed_by,
        ])->all();
}

function phaseHistoryWorkOrder(WorkOrderWorkPhase $phase, array $attributes = []): WorkOrder
{
    $workOrder = WorkOrder::factory()->create($attributes);
    $workOrder->forceFill(['work_phase' => $phase])->save();

    return $workOrder;
}

function phaseHistoryChange(WorkOrder $workOrder, ?WorkOrderWorkPhase $from, WorkOrderWorkPhase $to, string $at): WorkOrderPhaseChange
{
    return WorkOrderPhaseChange::query()->create([
        'work_order_id' => $workOrder->id,
        'from_phase' => $from,
        'to_phase' => $to,
        'changed_at' => $at,
        'origin' => WorkOrderPhaseChangeOrigin::App,
    ]);
}

function phaseHistoryContractActor(): User
{
    $actor = User::factory()->create();

    foreach (['terminate', 'reactivate', 'viewAll'] as $ability) {
        $actor->givePermissionTo(Permission::findOrCreate("contracts.{$ability}", 'web'));
    }

    Sanctum::actingAs($actor);

    return $actor;
}

function phaseHistoryTerminate(Contract $contract, string $systemKey): void
{
    test()->postJson("/api/contracts/{$contract->id}/terminate", [
        'terminated_at' => now()->toDateString(),
        'termination_reason' => 'Customer request',
        'contract_status_id' => ContractStatus::where('system_key', $systemKey)->sole()->id,
    ])->assertOk();
}

/**
 * @param  array<string, mixed>  $body
 * @return array<int, array<string, mixed>>
 */
function phaseHistoryRows(string $domain, array $body = []): array
{
    return test()->postJson("/api/tables/{$domain}/rows", ['startRow' => 0, 'endRow' => 50, ...$body])
        ->assertOk()
        ->json('items');
}

it('AC-001: creating a commessa records its birth, and the start of the work when born with a Responsabile', function () {
    $actor = User::factory()->create();
    $actor->givePermissionTo([Permission::findOrCreate('work-orders.create', 'web'), Permission::findOrCreate('work-orders.view', 'web')]);
    Sanctum::actingAs($actor);
    $create = fn (array $supervisorIds): WorkOrder => WorkOrder::query()->findOrFail(test()->postJson('/api/work-orders', [
        'quote_id' => Quote::factory()->create()->id, 'title' => 'Nuova', 'type' => 'processing',
        'start_date' => '2026-12-14', 'supervisor_ids' => $supervisorIds,
    ])->assertCreated()->json('data.id'));

    expect(phaseHistoryOf($create([])))->toBe([
        ['from' => null, 'to' => 'to_plan', 'origin' => 'app', 'by' => $actor->id],
    ])->and(phaseHistoryOf($create([User::factory()->create()->id])))->toBe([
        ['from' => null, 'to' => 'to_plan', 'origin' => 'app', 'by' => $actor->id],
        ['from' => 'to_plan', 'to' => 'in_progress', 'origin' => 'app', 'by' => $actor->id],
    ]);
});

it('AC-001: the first Responsabile records the start of the work; a save that keeps the phase records nothing', function () {
    $workOrder = phaseHistoryWorkOrder(WorkOrderWorkPhase::ToPlan);
    $actor = workOrderUserWith(['view', 'update']);
    Sanctum::actingAs($actor);

    $this->patchJson("/api/work-orders/{$workOrder->id}", ['title' => 'Rinominata'])->assertOk();
    $this->patchJson("/api/work-orders/{$workOrder->id}", ['supervisor_ids' => [User::factory()->create()->id]])->assertOk();
    $this->patchJson("/api/work-orders/{$workOrder->id}", ['supervisor_ids' => [User::factory()->create()->id]])->assertOk();

    expect(phaseHistoryOf($workOrder))->toBe([
        ['from' => 'to_plan', 'to' => 'in_progress', 'origin' => 'app', 'by' => $actor->id],
    ]);
});

it('AC-001: a forced closure and the reopening are recorded', function () {
    $function = BusinessFunction::factory()->create();
    $workflow = workOrderWorkflowFor('By function', ['business_function_id' => $function->id]);
    $line = QuoteLine::factory()->create(['product_id' => Product::factory()->create([
        'category_id' => ProductCategory::factory()->create(['business_function_id' => $function->id])->id,
    ])->id]);
    $workOrder = phaseHistoryWorkOrder(WorkOrderWorkPhase::InProgress, ['quote_id' => $line->quote_id]);
    $workOrder->quoteLines()->attach($line->id);
    $workOrder->forceFill(['work_order_workflow_status_id' => $workflow->statuses()->where('system_key', 'open')->value('id')])->save();
    $workOrder->supervisors()->attach(User::factory()->create()->id);
    Sanctum::actingAs(workOrderUserWith(['update']));

    $this->patchJson("/api/work-orders/{$workOrder->id}", [
        'is_force_closed' => true,
        'force_close_reason' => 'Fine',
        'force_close_status_id' => $workflow->statuses()->where('system_key', 'completed')->value('id'),
    ])->assertOk();
    $this->patchJson("/api/work-orders/{$workOrder->id}", ['is_force_closed' => false])->assertOk();

    expect(array_map(fn (array $change): array => [$change['from'], $change['to']], phaseHistoryOf($workOrder)))->toBe([
        ['in_progress', 'completed'],
        ['completed', 'in_progress'],
    ]);
});

it('AC-002: cancelling, terminating and reactivating a contract record each commessa whose phase moves', function () {
    $actor = phaseHistoryContractActor();
    $cancelled = Contract::factory()->create();
    $alreadyCancelled = phaseHistoryWorkOrder(WorkOrderWorkPhase::Cancelled, ['quote_id' => $cancelled->quote_id]);
    $cancelledOpen = phaseHistoryWorkOrder(WorkOrderWorkPhase::InProgress, ['quote_id' => $cancelled->quote_id]);
    $terminated = Contract::factory()->create();
    $toPlan = phaseHistoryWorkOrder(WorkOrderWorkPhase::ToPlan, ['quote_id' => $terminated->quote_id]);
    $done = phaseHistoryWorkOrder(WorkOrderWorkPhase::Completed, ['quote_id' => $terminated->quote_id]);

    phaseHistoryTerminate($cancelled, 'cancelled');
    phaseHistoryTerminate($terminated, 'terminated');
    $this->postJson("/api/contracts/{$terminated->id}/reactivate", [
        'contract_status_id' => ContractStatus::where('system_key', 'new')->sole()->id,
    ])->assertOk();

    expect(phaseHistoryOf($alreadyCancelled))->toBe([])
        ->and(phaseHistoryOf($cancelledOpen))->toBe([
            ['from' => 'in_progress', 'to' => 'cancelled', 'origin' => 'app', 'by' => $actor->id],
        ])
        ->and(phaseHistoryOf($toPlan))->toBe([
            ['from' => 'to_plan', 'to' => 'terminated', 'origin' => 'app', 'by' => $actor->id],
            ['from' => 'terminated', 'to' => 'to_plan', 'origin' => 'app', 'by' => $actor->id],
        ])
        ->and(phaseHistoryOf($done))->toBe([]);
});

it('AC-003: the recorder stays silent while muted, as during the legacy import', function () {
    $workOrder = WorkOrder::factory()->create();
    $recorder = app(WorkOrderPhaseChangeRecorder::class);

    WorkOrderPhaseChangeRecorder::muted(function () use ($recorder, $workOrder): void {
        $recorder->born($workOrder);
        $recorder->record($workOrder, WorkOrderWorkPhase::ToPlan, WorkOrderWorkPhase::InProgress);
        $recorder->recordMany([['work_order_id' => $workOrder->id, 'from' => 'in_progress', 'to' => 'terminated']]);
    });

    expect(phaseHistoryOf($workOrder))->toBe([]);
});

it('AC-003: importing a legacy commessa records no history', function () {
    seedMigrationsConfig();
    $quote = Quote::factory()->create(['old_id' => 42]);
    QuoteLine::factory()->create(['quote_id' => $quote->id, 'old_id' => 900, 'sort_order' => 0]);
    User::factory()->create(['old_id' => 61]);

    runLegacyWorkOrdersImport([legacyWorkOrderRecord(['quote_line_ids' => [900], 'supervisor_user_ids' => [61]])], migrationsSuperAdminActor());

    expect(WorkOrder::query()->where('old_id', 17)->exists())->toBeTrue()
        ->and(WorkOrderPhaseChange::query()->count())->toBe(0);
});

it('AC-004: the detail endpoint lists the history newest first and is gated on the commessa', function () {
    $author = User::factory()->create(['name' => 'Mario Rossi']);
    $workOrder = phaseHistoryWorkOrder(WorkOrderWorkPhase::InProgress);
    phaseHistoryChange($workOrder, null, WorkOrderWorkPhase::ToPlan, '2026-11-01 08:00:00');
    phaseHistoryChange($workOrder, WorkOrderWorkPhase::ToPlan, WorkOrderWorkPhase::InProgress, '2026-11-05 09:30:00')
        ->forceFill(['changed_by' => $author->id, 'origin' => WorkOrderPhaseChangeOrigin::Recovered])->save();

    Sanctum::actingAs(workOrderUserWith(['view']));
    $data = $this->getJson("/api/work-orders/{$workOrder->id}/phase-changes")->assertOk()->json('data');

    expect($data)->toHaveCount(2)
        ->and($data[0])->toMatchArray([
            'work_order_id' => $workOrder->id, 'from_phase' => 'to_plan', 'to_phase' => 'in_progress',
            'changed_by' => ['id' => $author->id, 'name' => 'Mario Rossi'], 'origin' => 'recovered',
        ])
        ->and($data[0]['changed_at'])->toStartWith('2026-11-05T09:30:00')
        ->and($data[1])->toMatchArray(['from_phase' => null, 'to_phase' => 'to_plan', 'changed_by' => null, 'origin' => 'app']);

    Sanctum::actingAs(User::factory()->create());
    $this->getJson("/api/work-orders/{$workOrder->id}/phase-changes")->assertForbidden();
    Sanctum::actingAs(workOrderUserWith(['view']));
    $this->getJson('/api/work-orders/999999/phase-changes')->assertNotFound();
});

it('AC-005: the bulk domain lists only the visible commesse and filters by phase, date and origin', function () {
    $member = User::factory()->create();
    $mine = phaseHistoryWorkOrder(WorkOrderWorkPhase::Completed, ['code' => 'COM-1001']);
    $mine->supervisors()->attach($member->id);
    $other = phaseHistoryWorkOrder(WorkOrderWorkPhase::Completed, ['code' => 'COM-1002']);
    phaseHistoryChange($mine, null, WorkOrderWorkPhase::ToPlan, '2026-10-01 08:00:00');
    phaseHistoryChange($mine, WorkOrderWorkPhase::InProgress, WorkOrderWorkPhase::Completed, '2026-12-10 08:00:00')
        ->forceFill(['origin' => WorkOrderPhaseChangeOrigin::LegacyDate])->save();
    phaseHistoryChange($other, WorkOrderWorkPhase::InProgress, WorkOrderWorkPhase::Completed, '2026-12-10 08:00:00');

    foreach (['viewAny', 'view'] as $ability) {
        $member->givePermissionTo(Permission::findOrCreate("work-orders.{$ability}", 'web'));
    }
    Sanctum::actingAs($member);

    $all = phaseHistoryRows('work-order-phase-changes');
    $closedInDecember = phaseHistoryRows('work-order-phase-changes', ['filterModel' => [
        'to_phase' => ['filterType' => 'set', 'values' => ['completed']],
        'changed_at' => ['filterType' => 'date', 'type' => 'inRange', 'dateFrom' => '2026-12-01', 'dateTo' => '2026-12-31'],
        'origin' => ['filterType' => 'set', 'values' => ['legacy_date']],
    ]]);

    expect(collect($all)->pluck('work_order_code')->unique()->values()->all())->toBe(['COM-1001'])
        ->and($all[0])->toMatchArray(['work_order_id' => $mine->id, 'from_phase' => 'in_progress', 'to_phase' => 'completed', 'origin' => 'legacy_date'])
        ->and($closedInDecember)->toHaveCount(1);

    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/tables/work-order-phase-changes/rows', ['startRow' => 0, 'endRow' => 50])->assertForbidden();
});

it('AC-006: the grid phase dates take the last entry, only while the commessa is in that phase', function () {
    $closed = phaseHistoryWorkOrder(WorkOrderWorkPhase::Completed);
    phaseHistoryChange($closed, WorkOrderWorkPhase::ToPlan, WorkOrderWorkPhase::InProgress, '2026-10-01 08:00:00');
    phaseHistoryChange($closed, WorkOrderWorkPhase::InProgress, WorkOrderWorkPhase::Completed, '2026-10-20 08:00:00');
    phaseHistoryChange($closed, WorkOrderWorkPhase::Completed, WorkOrderWorkPhase::InProgress, '2026-11-02 08:00:00');
    phaseHistoryChange($closed, WorkOrderWorkPhase::InProgress, WorkOrderWorkPhase::Completed, '2026-11-15 08:00:00');
    $reopened = phaseHistoryWorkOrder(WorkOrderWorkPhase::ToPlan);
    phaseHistoryChange($reopened, WorkOrderWorkPhase::ToPlan, WorkOrderWorkPhase::InProgress, '2026-09-01 08:00:00');
    phaseHistoryChange($reopened, WorkOrderWorkPhase::InProgress, WorkOrderWorkPhase::Terminated, '2026-09-10 08:00:00');
    phaseHistoryChange($reopened, WorkOrderWorkPhase::Terminated, WorkOrderWorkPhase::ToPlan, '2026-09-20 08:00:00');
    $terminated = phaseHistoryWorkOrder(WorkOrderWorkPhase::Terminated);
    phaseHistoryChange($terminated, WorkOrderWorkPhase::InProgress, WorkOrderWorkPhase::Terminated, '2026-12-01 08:00:00');
    Sanctum::actingAs(workOrderUserWith(['viewAny', 'view']));

    $rows = collect(phaseHistoryRows('work-orders'))->keyBy('id');
    $date = fn (int $id, string $column): ?string => $rows[$id][$column] === null ? null : substr((string) $rows[$id][$column], 0, 10);
    $filtered = fn (string $column, array $filter): array => collect(phaseHistoryRows('work-orders', [
        'filterModel' => [$column => ['filterType' => 'date', ...$filter]],
    ]))->pluck('id')->all();
    $sorted = collect(phaseHistoryRows('work-orders', ['sortModel' => [['colId' => 'planned_at', 'sort' => 'desc']]]))->pluck('id')->all();

    expect([$date($closed->id, 'planned_at'), $date($closed->id, 'closed_at'), $date($closed->id, 'terminated_at')])
        ->toBe(['2026-11-02', '2026-11-15', null])
        ->and([$date($reopened->id, 'planned_at'), $date($reopened->id, 'closed_at'), $date($reopened->id, 'terminated_at')])
        ->toBe([null, null, null])
        ->and([$date($terminated->id, 'planned_at'), $date($terminated->id, 'terminated_at')])->toBe([null, '2026-12-01'])
        ->and($filtered('closed_at', ['type' => 'inRange', 'dateFrom' => '2026-11-01', 'dateTo' => '2026-11-30']))->toBe([$closed->id])
        ->and($filtered('terminated_at', ['type' => 'greaterThan', 'dateFrom' => '2026-11-01']))->toBe([$terminated->id])
        ->and($sorted[0])->toBe($closed->id);
});
