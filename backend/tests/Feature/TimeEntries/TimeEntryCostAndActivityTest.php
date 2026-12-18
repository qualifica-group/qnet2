<?php

use App\Models\PayrollCost;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Spec 0460: cost of the voci behind `time-entries.viewCost` (D-3/D-4) and the
| `activity` block of the team view (D-6). 2026-09-14 is a Monday.
|--------------------------------------------------------------------------
*/

const COST_LIST = '/api/time-entries?date_from=2026-09-14&date_to=2026-09-20';

// ---------------------------------------------------------------------------
// AC-006 — no permission, no cost field
// ---------------------------------------------------------------------------

it('AC-006: without viewCost the list and the overview carry no cost and the meta says so', function () {
    $actor = trackingActorWith(['viewAny'], '20.00');
    TimeEntry::factory()->forUser($actor)->onDate('2026-09-14')->create(['minutes' => 90]);
    Sanctum::actingAs($actor);

    $list = $this->getJson(COST_LIST)->assertOk();
    $overview = $this->getJson('/api/time-entries/stats/overview?date_from=2026-09-14&date_to=2026-09-20')->assertOk();

    $day = collect($list->json('items'))->firstWhere('date', '2026-09-14');
    expect($list->json('meta.can_view_cost'))->toBeFalse()
        ->and($day)->not->toHaveKey('cost')
        ->and($day['entries'][0])->not->toHaveKey('cost_cents')
        ->and($overview->json('data'))->not->toHaveKey('cost');
});

// ---------------------------------------------------------------------------
// AC-007 — contract rate
// ---------------------------------------------------------------------------

it('AC-007: 90 minutes at 20.00 per hour are 3000 cents, on the voce, the day and the overview', function () {
    $actor = trackingActorWith(['viewAny', 'viewCost'], '20.00');
    TimeEntry::factory()->forUser($actor)->onDate('2026-09-14')->create(['minutes' => 90]);
    TimeEntry::factory()->forUser($actor)->onDate('2026-09-14')->create(['minutes' => 30]);
    Sanctum::actingAs($actor);

    $list = $this->getJson(COST_LIST)->assertOk();
    $overview = $this->getJson('/api/time-entries/stats/overview?date_from=2026-09-14&date_to=2026-09-20')->assertOk();

    $day = collect($list->json('items'))->firstWhere('date', '2026-09-14');
    expect($list->json('meta.can_view_cost'))->toBeTrue()
        ->and(collect($day['entries'])->pluck('cost_cents')->sort()->values()->all())->toBe([1000, 3000])
        ->and($day['cost'])->toBe(['total_cents' => 4000, 'unpriced_minutes' => 0])
        ->and($overview->json('data.cost'))->toBe(['total_cents' => 4000, 'unpriced_minutes' => 0]);
});

it('AC-007: a user without contract condition has cost_cents null and the minutes go in unpriced_minutes', function () {
    $actor = trackingActorWith(['viewAny', 'viewCost']);
    TimeEntry::factory()->forUser($actor)->onDate('2026-09-14')->create(['minutes' => 90]);
    Sanctum::actingAs($actor);

    $list = $this->getJson(COST_LIST)->assertOk();
    $overview = $this->getJson('/api/time-entries/stats/overview?date_from=2026-09-14&date_to=2026-09-20')->assertOk();

    $day = collect($list->json('items'))->firstWhere('date', '2026-09-14');
    expect($day['entries'][0])->toHaveKey('cost_cents')
        ->and($day['entries'][0]['cost_cents'])->toBeNull()
        ->and($day['cost'])->toBe(['total_cents' => 0, 'unpriced_minutes' => 90])
        ->and($overview->json('data.cost'))->toBe(['total_cents' => 0, 'unpriced_minutes' => 90]);
});

it('AC-007: the condition in force on the date of the voce counts, one starting later does not', function () {
    $actor = trackingActorWith(['viewAny', 'viewCost'], '20.00', '2026-09-15');
    TimeEntry::factory()->forUser($actor)->onDate('2026-09-14')->create(['minutes' => 60]);
    TimeEntry::factory()->forUser($actor)->onDate('2026-09-15')->create(['minutes' => 60]);
    Sanctum::actingAs($actor);

    $days = collect($this->getJson(COST_LIST)->assertOk()->json('items'));

    expect($days->firstWhere('date', '2026-09-14')['entries'][0]['cost_cents'])->toBeNull()
        ->and($days->firstWhere('date', '2026-09-15')['entries'][0]['cost_cents'])->toBe(2000);
});

// ---------------------------------------------------------------------------
// AC-008 — imported payroll
// ---------------------------------------------------------------------------

it('AC-008: in a month with payroll of 1000.00 and 6000 minutes logged, a voce of 600 minutes is 10000 cents', function () {
    $actor = trackingActorWith(['viewAny', 'viewCost'], '20.00');
    PayrollCost::factory()->create(['user_id' => $actor->id, 'period' => '2026-09', 'total_cost' => '1000.00']);
    TimeEntry::factory()->forUser($actor)->onDate('2026-09-14')->create(['minutes' => 600]);
    // The rest of the month, outside the period the caller filters on: it still counts for the spread.
    TimeEntry::factory()->forUser($actor)->onDate('2026-09-28')->create(['minutes' => 5400]);
    Sanctum::actingAs($actor);

    $list = $this->getJson(COST_LIST)->assertOk();

    $day = collect($list->json('items'))->firstWhere('date', '2026-09-14');
    expect($day['entries'][0]['cost_cents'])->toBe(10000)
        ->and($day['cost'])->toBe(['total_cents' => 10000, 'unpriced_minutes' => 0]);
});

it('AC-008: a month without payroll keeps the contract rate while another month of the same user uses the payroll', function () {
    $actor = trackingActorWith(['viewAny', 'viewCost'], '20.00');
    PayrollCost::factory()->create(['user_id' => $actor->id, 'period' => '2026-08', 'total_cost' => '1000.00']);
    TimeEntry::factory()->forUser($actor)->onDate('2026-08-31')->create(['minutes' => 100]);
    TimeEntry::factory()->forUser($actor)->onDate('2026-09-14')->create(['minutes' => 60]);
    Sanctum::actingAs($actor);

    $days = collect($this->getJson('/api/time-entries?date_from=2026-08-31&date_to=2026-09-14')->assertOk()->json('items'));

    expect($days->firstWhere('date', '2026-08-31')['entries'][0]['cost_cents'])->toBe(100000)
        ->and($days->firstWhere('date', '2026-09-14')['entries'][0]['cost_cents'])->toBe(2000);
});

// ---------------------------------------------------------------------------
// AC-009 — team view activity
// ---------------------------------------------------------------------------

it('AC-009: the team view reports hours, days, voci, commessa share and notes to complete per person', function () {
    $admin = trackingActorWith(['viewAny', 'viewAll']);
    $member = User::factory()->create();
    $idle = User::factory()->create();
    $workOrder = WorkOrder::factory()->create();

    $log = fn (string $date, int $minutes, ?string $notes, ?WorkOrder $order = null) => TimeEntry::factory()->forUser($member)->onDate($date)->create([
        'minutes' => $minutes, 'notes' => $notes, 'work_order_id' => $order?->id,
    ]);
    $log('2026-09-14', 60, 'Nota completa e lunga', $workOrder);
    $log('2026-09-14', 30, 'corta', $workOrder);          // short: to complete
    $log('2026-09-19', 45, null);                          // Saturday, still counts: no note
    $log('2026-09-20', 15, '   nove car   ', null);        // 8 characters once trimmed: to complete
    Sanctum::actingAs($admin);

    $items = collect($this->getJson('/api/time-entries/stats/team?date_from=2026-09-14&date_to=2026-09-20')->assertOk()->json('data.items'))->keyBy('user.id');

    expect($items[$member->id]['activity'])->toBe([
        'tracked_minutes' => 150,
        'tracked_days' => 3,
        'entry_count' => 4,
        'work_order_entry_count' => 2,
        'work_order_entry_percentage' => 50,
        'missing_note_count' => 3,
    ])->and($items[$idle->id]['activity'])->toBe([
        'tracked_minutes' => 0,
        'tracked_days' => 0,
        'entry_count' => 0,
        'work_order_entry_count' => 0,
        'work_order_entry_percentage' => null,
        'missing_note_count' => 0,
    ]);
});

it('D-13: a voce registered on a task without a note is not a note to complete; one owning its task is', function () {
    $admin = trackingActorWith(['viewAny', 'viewAll']);
    $member = User::factory()->create();
    $task = Task::factory()->create();
    TimeEntry::factory()->forUser($member)->onDate('2026-09-14')->create(['minutes' => 10, 'notes' => null, 'task_id' => $task->id]);
    $own = Task::factory()->create();
    $owning = TimeEntry::factory()->forUser($member)->onDate('2026-09-14')->create(['minutes' => 10, 'notes' => null, 'task_id' => $own->id]);
    $owning->forceFill(['owns_task' => true])->save();
    Sanctum::actingAs($admin);

    $items = collect($this->getJson('/api/time-entries/stats/team?date_from=2026-09-14&date_to=2026-09-20')->assertOk()->json('data.items'))->keyBy('user.id');

    expect($items[$member->id]['activity'])->toMatchArray(['entry_count' => 2, 'missing_note_count' => 1]);
});

it('AC-009: a note of 10 characters after the trim is complete, and the activity ignores voci outside the period', function () {
    $admin = trackingActorWith(['viewAny', 'viewAll']);
    $member = User::factory()->create();
    TimeEntry::factory()->forUser($member)->onDate('2026-09-14')->create(['minutes' => 10, 'notes' => '  1234567890  ']);
    TimeEntry::factory()->forUser($member)->onDate('2026-09-21')->create(['minutes' => 10, 'notes' => null]);
    Sanctum::actingAs($admin);

    $items = collect($this->getJson('/api/time-entries/stats/team?date_from=2026-09-14&date_to=2026-09-20')->assertOk()->json('data.items'))->keyBy('user.id');

    expect($items[$member->id]['activity'])->toMatchArray(['entry_count' => 1, 'missing_note_count' => 0, 'work_order_entry_percentage' => 0]);
});
