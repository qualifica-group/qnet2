<?php

use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\TimeEntries\TimeEntryCostCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

/**
 * Commessa segnatempo view (spec 0467): GET /api/work-orders/{workOrder}/time-entries.
 */
uses(RefreshDatabase::class);

function workOrderTimeEntriesUrl(WorkOrder $workOrder): string
{
    return "/api/work-orders/{$workOrder->id}/time-entries";
}

function workOrderTimeEntriesViewer(bool $viewCost = false, bool $viewAll = true): User
{
    $user = workOrderInvoicesUserWith(['viewInvoices'], $viewAll);
    if ($viewCost) {
        Permission::findOrCreate('time-entries.viewCost');
        $user->givePermissionTo('time-entries.viewCost');
    }

    return $user;
}

it('AC-001: lists every voce of the commessa, of all the people, newest first', function () {
    $workOrder = WorkOrder::factory()->create();
    $anna = User::factory()->create();
    $bruno = User::factory()->create();
    $older = TimeEntry::factory()->forUser($anna)->onDate('2026-09-14')->create(['work_order_id' => $workOrder->id, 'start_time' => '09:00', 'end_time' => '10:00', 'minutes' => 60]);
    $morning = TimeEntry::factory()->forUser($bruno)->onDate('2026-09-15')->create(['work_order_id' => $workOrder->id, 'start_time' => '08:00', 'end_time' => '09:00', 'minutes' => 60]);
    $afternoon = TimeEntry::factory()->forUser($anna)->onDate('2026-09-15')->create(['work_order_id' => $workOrder->id, 'start_time' => '14:00', 'end_time' => '15:30', 'minutes' => 90]);
    TimeEntry::factory()->forUser($anna)->onDate('2026-09-15')->create(['work_order_id' => WorkOrder::factory()->create()->id]);
    TimeEntry::factory()->forUser($anna)->onDate('2026-09-15')->create(['work_order_id' => null]);
    Sanctum::actingAs(workOrderTimeEntriesViewer());

    $response = $this->getJson(workOrderTimeEntriesUrl($workOrder))->assertOk()->assertJsonPath('success', true);

    expect(array_column($response->json('data.entries'), 'id'))->toBe([$afternoon->id, $morning->id, $older->id]);
    $row = $response->json('data.entries.0');
    expect(array_keys($row))->toBe([
        'id', 'date', 'user', 'title', 'task_type', 'task_category', 'task', 'work_order_stage',
        'start_time', 'end_time', 'minutes', 'notes',
    ]);
    expect($row['date'])->toBe('2026-09-15')
        ->and($row['user'])->toBe(['id' => $anna->id, 'name' => $anna->name])
        ->and($row['start_time'])->toBe('14:00')
        ->and($row['minutes'])->toBe(90);
});

it('AC-002: 403 without viewInvoices or outside the scope, 404 on a missing commessa, 401 unauthenticated', function () {
    $workOrder = WorkOrder::factory()->create();

    Sanctum::actingAs(workOrderInvoicesUserWith(['view']));
    $this->getJson(workOrderTimeEntriesUrl($workOrder))->assertForbidden()->assertJsonPath('success', false);

    Sanctum::actingAs(workOrderTimeEntriesViewer(viewAll: false));
    $this->getJson(workOrderTimeEntriesUrl($workOrder))->assertForbidden();
    $this->getJson('/api/work-orders/999999/time-entries')->assertNotFound();

    $inScope = workOrderTimeEntriesViewer(viewAll: false);
    $workOrder->supervisors()->attach($inScope->id);
    Sanctum::actingAs($inScope);
    $this->getJson(workOrderTimeEntriesUrl($workOrder))->assertOk();

    $this->app['auth']->forgetGuards();
    $this->getJson(workOrderTimeEntriesUrl($workOrder))->assertUnauthorized();
});

it('AC-003: without viewCost no cost key appears anywhere', function () {
    $workOrder = WorkOrder::factory()->create();
    $paid = trackingActorWith([], '20.00');
    TimeEntry::factory()->forUser($paid)->onDate('2026-09-14')->create(['work_order_id' => $workOrder->id, 'minutes' => 90]);
    Sanctum::actingAs(workOrderTimeEntriesViewer());

    $data = $this->getJson(workOrderTimeEntriesUrl($workOrder))->assertOk()->json('data');

    expect($data['can_view_cost'])->toBeFalse()
        ->and($data['totals'])->not->toHaveKeys(['cost_cents', 'unpriced_minutes'])
        ->and($data['people'][0])->not->toHaveKeys(['cost_cents', 'unpriced_minutes'])
        ->and($data['entries'][0])->not->toHaveKey('cost_cents');
});

it('AC-004: with viewCost the costs match the calculator, a person without contract is unpriced', function () {
    $workOrder = WorkOrder::factory()->create();
    $paid = trackingActorWith([], '20.00');
    $unpaid = trackingActorWith([]);
    TimeEntry::factory()->forUser($paid)->onDate('2026-09-14')->create(['work_order_id' => $workOrder->id, 'minutes' => 90]);
    TimeEntry::factory()->forUser($paid)->onDate('2026-09-15')->create(['work_order_id' => $workOrder->id, 'minutes' => 30]);
    TimeEntry::factory()->forUser($unpaid)->onDate('2026-09-15')->create(['work_order_id' => $workOrder->id, 'minutes' => 45]);
    Sanctum::actingAs(workOrderTimeEntriesViewer(viewCost: true));

    $data = $this->getJson(workOrderTimeEntriesUrl($workOrder))->assertOk()->json('data');

    $entries = TimeEntry::query()->where('work_order_id', $workOrder->id)->get();
    $expected = app(TimeEntryCostCalculator::class)->forEntries($entries);
    $people = collect($data['people'])->keyBy('user.id');
    expect($data['can_view_cost'])->toBeTrue()
        ->and(collect($data['entries'])->pluck('cost_cents', 'id')->all())->toEqual($expected)
        ->and($data['totals'])->toMatchArray(['minutes' => 165, 'cost_cents' => 4000, 'unpriced_minutes' => 45])
        ->and($people[$paid->id])->toMatchArray(['minutes' => 120, 'entries_count' => 2, 'cost_cents' => 4000, 'unpriced_minutes' => 0])
        ->and($people[$unpaid->id])->toMatchArray(['minutes' => 45, 'entries_count' => 1, 'cost_cents' => 0, 'unpriced_minutes' => 45]);
});

it('AC-005: totals and people are consistent with the voci; an empty commessa returns zeros', function () {
    $workOrder = WorkOrder::factory()->create();
    $anna = User::factory()->create(['name' => 'Anna']);
    $bruno = User::factory()->create(['name' => 'Bruno']);
    $carla = User::factory()->create(['name' => 'Carla']);
    TimeEntry::factory()->forUser($anna)->create(['work_order_id' => $workOrder->id, 'minutes' => 60]);
    TimeEntry::factory()->forUser($bruno)->create(['work_order_id' => $workOrder->id, 'minutes' => 30]);
    TimeEntry::factory()->forUser($bruno)->create(['work_order_id' => $workOrder->id, 'minutes' => 90]);
    TimeEntry::factory()->forUser($carla)->create(['work_order_id' => $workOrder->id, 'minutes' => 60]);
    Sanctum::actingAs(workOrderTimeEntriesViewer());

    $data = $this->getJson(workOrderTimeEntriesUrl($workOrder))->assertOk()->json('data');

    expect($data['totals'])->toBe(['people_count' => 3, 'minutes' => 240, 'entries_count' => 4])
        ->and(array_column(array_column($data['people'], 'user'), 'name'))->toBe(['Bruno', 'Anna', 'Carla'])
        ->and($data['people'][0])->toBe(['user' => ['id' => $bruno->id, 'name' => 'Bruno'], 'minutes' => 120, 'entries_count' => 2]);

    $empty = $this->getJson(workOrderTimeEntriesUrl(WorkOrder::factory()->create()))->assertOk()->json('data');
    expect($empty)->toBe([
        'can_view_cost' => false,
        'totals' => ['people_count' => 0, 'minutes' => 0, 'entries_count' => 0],
        'people' => [],
        'entries' => [],
    ]);
});

it('AC-006: the number of queries does not grow with the voci', function () {
    $countQueries = function (WorkOrder $workOrder): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(workOrderTimeEntriesUrl($workOrder))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };
    Sanctum::actingAs(workOrderTimeEntriesViewer(viewCost: true));
    $small = WorkOrder::factory()->create();
    $large = WorkOrder::factory()->create();
    TimeEntry::factory()->forUser(trackingActorWith([], '20.00'))->create(['work_order_id' => $small->id]);
    foreach (range(1, 4) as $person) {
        TimeEntry::factory()->count(3)->forUser(trackingActorWith([], '20.00'))->create(['work_order_id' => $large->id]);
    }

    $countQueries($small);

    expect($countQueries($large))->toBe($countQueries($small));
});
