<?php

use App\Enums\WorkOrderType;
use App\Enums\WorkOrderWorkPhase;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/*
 * Spec 0445 (D-15): the commesse of one Albero node.
 * REQUIREMENT CHANGED (spec 0447, D-5): served at GET /api/work-orders/tree/records as `records`.
 */

function workOrderTreeMembersUser(bool $withAmounts = true): User
{
    $user = workOrderUserWith(['viewAny']);

    foreach (['viewContractData', 'viewCosts'] as $ability) {
        Permission::findOrCreate("work-orders.{$ability}");
    }

    if ($withAmounts) {
        $user->givePermissionTo(['work-orders.viewContractData', 'work-orders.viewCosts']);
    }

    return $user;
}

/**
 * @param  array<int, string>  $path
 */
function workOrderTreeMembersRequest(array $path, array $extra = []): TestResponse
{
    return test()->getJson('/api/work-orders/tree/records?'.http_build_query(['path' => $path, ...$extra]));
}

/**
 * @return array<int, int>
 */
function workOrderTreeMemberIds(TestResponse $response): array
{
    return collect($response->assertOk()->json('data.records'))->pluck('id')->all();
}

it('denies the list without work-orders.viewAny', function () {
    Sanctum::actingAs(User::factory()->create());

    workOrderTreeMembersRequest(['work_phase:to_plan'])->assertForbidden();
});

it('rejects a malformed or repeated path', function (array $path) {
    Sanctum::actingAs(workOrderTreeMembersUser());

    workOrderTreeMembersRequest($path)->assertUnprocessable();
})->with([
    'unknown level' => [['type:processing']],
    'no key' => [['company']],
    'repeated level' => [['company:1', 'company:2']],
]);

it('lists the commesse matching every step of the path, newest first', function () {
    Sanctum::actingAs(workOrderTreeMembersUser());
    $supervisor = User::factory()->create();
    $older = WorkOrder::factory()->create();
    $newer = WorkOrder::factory()->create();
    $completed = WorkOrder::factory()->create();
    foreach ([$older, $newer, $completed] as $workOrder) {
        $workOrder->supervisors()->attach($supervisor->id);
    }
    $completed->forceFill(['work_phase' => WorkOrderWorkPhase::Completed])->save();
    WorkOrder::factory()->create();

    $response = workOrderTreeMembersRequest(["supervisor:{$supervisor->id}", 'work_phase:to_plan']);

    expect(workOrderTreeMemberIds($response))->toBe([$newer->id, $older->id])
        ->and($response->json('data.records.0'))->toMatchArray([
            'code' => $newer->code,
            'title' => $newer->title,
            'client' => $newer->quote->opportunity->registry->name,
            'work_phase' => 'to_plan',
            'workflow_status' => $newer->workOrderWorkflowStatus->name,
            'revenue_cents' => 0,
        ]);
});

it('lists the commesse without a value under none, and every commessa for an empty path', function () {
    Sanctum::actingAs(workOrderTreeMembersUser());
    $assigned = WorkOrder::factory()->create();
    $assigned->supervisors()->attach(User::factory()->create()->id);
    $unassigned = WorkOrder::factory()->create();
    WorkOrder::factory()->create(['type' => WorkOrderType::Project]);

    expect(workOrderTreeMemberIds(workOrderTreeMembersRequest(['supervisor:none'])))->toBe([$unassigned->id])
        ->and(workOrderTreeMemberIds(workOrderTreeMembersRequest([])))->toBe([$unassigned->id, $assigned->id]);
});

it('carries the amounts only for whoever sees the contract data', function (bool $withAmounts) {
    Sanctum::actingAs(workOrderTreeMembersUser($withAmounts));
    $workOrder = WorkOrder::factory()->create();
    contractDataLine($workOrder, 'consultancy', 1000);

    $response = workOrderTreeMembersRequest(['work_phase:to_plan']);

    // REQUIREMENT CHANGED (spec 0447, D-5): no `amounts_visible` flag, a hidden value is null.
    expect($response->assertOk()->json('data.records.0.revenue_cents'))->toBe($withAmounts ? 100000 : null)
        ->and($response->json('data.records.0.mol_cents'))->toBe($withAmounts ? 100000 : null);
})->with([true, false]);

it('shows only the commesse the actor may see', function () {
    Permission::findOrCreate('work-orders.viewAny');
    Permission::findOrCreate('work-orders.viewAll');
    $actor = User::factory()->create();
    $actor->givePermissionTo('work-orders.viewAny');
    Sanctum::actingAs($actor);
    $mine = WorkOrder::factory()->create();
    $mine->supervisors()->attach($actor->id);
    WorkOrder::factory()->create();

    expect(workOrderTreeMemberIds(workOrderTreeMembersRequest([])))->toBe([$mine->id]);
});
