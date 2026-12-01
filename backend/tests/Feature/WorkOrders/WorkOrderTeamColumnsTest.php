<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

// User request 2026-11-09: the "Partecipanti" column beside the Responsabili,
// and both as person pickers in the advanced filters, as on the Task grid.

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $payload
 * @return array<int, int>
 */
function workOrderIdsMatching(array $payload): array
{
    $items = test()->postJson('/api/tables/work-orders/rows', ['startRow' => 0, 'endRow' => 50, ...$payload])
        ->assertOk()
        ->json('items');

    return collect($items)->pluck('id')->sort()->values()->all();
}

function workOrderWithParticipant(User $participant): WorkOrder
{
    $workOrder = WorkOrder::factory()->create();
    $workOrder->participants()->attach($participant->id, ['position' => 1]);

    return $workOrder;
}

it('declares the participants column right after the supervisors, editable as a list of people', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny', 'update']));

    $columns = collect($this->getJson('/api/tables/work-orders/columns')->assertOk()->json('data.columns'));
    $supervisorsIndex = $columns->search(static fn (array $column): bool => $column['id'] === 'supervisors');

    expect($columns[$supervisorsIndex + 1])->toMatchArray([
        'id' => 'participants',
        'label' => 'workOrders.columns.participants',
        'visible' => true,
        'sortable' => false,
        'filterType' => 'set',
        'editable' => true,
        'editor' => 'multiselect',
    ]);
});

it('returns the participants in the row in their position order, with the avatar field', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));
    $first = User::factory()->create(['name' => 'Zeno Primo']);
    $second = User::factory()->create(['name' => 'Anna Seconda']);
    $workOrder = WorkOrder::factory()->create();
    $workOrder->participants()->attach([$second->id => ['position' => 2], $first->id => ['position' => 1]]);

    $row = $this->postJson('/api/tables/work-orders/rows', ['startRow' => 0, 'endRow' => 50])->assertOk()->json('items.0');

    expect($row['participants'])->toBe([
        ['id' => $first->id, 'name' => 'Zeno Primo', 'avatar_url' => null],
        ['id' => $second->id, 'name' => 'Anna Seconda', 'avatar_url' => null],
    ]);
});

// REQUIREMENT CHANGED (user request 2026-11-27): the Commesse page takes the legacy
// QNet filters; the two separate pickers stay on the Progetti grid only.
// REQUIREMENT CHANGED (user request 2026-12-01): the Commesse page's "Utenti" picker
// (Responsabile or Partecipante) becomes two pickers, "Responsabili" and "Partecipanti".
it('offers supervisors and participants as separate pickers on both the Progetti grid and the Commesse page', function () {
    // The project grid has its own `project-work-orders.viewAny` (2026-11-25).
    Sanctum::actingAs(workOrderUserWith(['viewAny'])->givePermissionTo(Permission::findOrCreate('project-work-orders.viewAny', 'web')));

    $names = static fn (string $domain): array => array_column(test()->getJson("/api/tables/{$domain}/columns")->assertOk()->json('data.advancedFilters'), 'name');

    expect($names('project-work-orders'))->toContain('supervisors', 'participants')
        ->and($names('work-orders'))->toContain('supervisors', 'participants')
        ->and($names('work-orders'))->not->toContain('team_members');
});

it('offers on the Commesse page a multi-value picker per role', function (string $name) {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));

    $filter = collect($this->getJson('/api/tables/work-orders/columns')->assertOk()->json('data.advancedFilters'))->firstWhere('name', $name);

    expect($filter)->toMatchArray([
        'label' => "workOrders.advancedFilters.{$name}",
        'placeholder' => "workOrders.advancedFilters.{$name}Placeholder",
        'type' => 'relation',
        'multiple' => true,
        'source' => ['resource' => 'users'],
    ]);
})->with(['supervisors', 'participants']);

it('filters by participant, matching a work order where any picked person takes part and never as supervisor only', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));
    $picked = User::factory()->create();
    $asParticipant = workOrderWithParticipant($picked);
    WorkOrder::factory()->create()->supervisors()->attach($picked->id);
    workOrderWithParticipant(User::factory()->create());

    expect(workOrderIdsMatching(['advancedFilters' => ['participants' => [$picked->id]]]))->toBe([$asParticipant->id]);
});

it('requires both roles when both pickers are filled', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));
    $supervisor = User::factory()->create();
    $participant = User::factory()->create();
    $both = workOrderWithParticipant($participant);
    $both->supervisors()->attach($supervisor->id);
    workOrderWithParticipant($participant);
    WorkOrder::factory()->create()->supervisors()->attach($supervisor->id);

    expect(workOrderIdsMatching(['advancedFilters' => ['supervisors' => [$supervisor->id], 'participants' => [$participant->id]]]))
        ->toBe([$both->id]);
});

it('filters by supervisor, matching a work order where any picked person is supervisor and never as participant only', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));
    $picked = User::factory()->create();
    $alsoPicked = User::factory()->create();
    workOrderWithParticipant($picked);
    $asSupervisor = WorkOrder::factory()->create();
    $asSupervisor->supervisors()->attach($picked->id);
    $otherSupervisor = WorkOrder::factory()->create();
    $otherSupervisor->supervisors()->attach($alsoPicked->id);
    WorkOrder::factory()->create();

    expect(workOrderIdsMatching(['advancedFilters' => ['supervisors' => [$picked->id]]]))->toBe([$asSupervisor->id])
        ->and(workOrderIdsMatching(['advancedFilters' => ['supervisors' => [$picked->id, $alsoPicked->id]]]))
        ->toBe([$asSupervisor->id, $otherSupervisor->id]);
});

it('refuses the dropped users filter on the Commesse page', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));

    $this->postJson('/api/tables/work-orders/rows', ['startRow' => 0, 'endRow' => 50, 'advancedFilters' => ['team_members' => [1]]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('advancedFilters.team_members');
});

it('keeps the supervisors filter inside the visibility scope', function () {
    $actor = workOrderUserWith(['viewAny']);
    $actor->revokePermissionTo('work-orders.viewAll');
    Sanctum::actingAs($actor);
    $person = User::factory()->create();
    WorkOrder::factory()->create()->supervisors()->attach($person->id);
    $mine = WorkOrder::factory()->create();
    $mine->supervisors()->attach([$person->id, $actor->id]);

    expect(workOrderIdsMatching(['advancedFilters' => ['supervisors' => [$person->id]]]))->toBe([$mine->id]);
});

it('filters the participants column by name and by the blank entry', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));
    $matching = workOrderWithParticipant(User::factory()->create(['name' => 'Laura Bianchi']));
    workOrderWithParticipant(User::factory()->create(['name' => 'Marco Rossi']));
    $empty = WorkOrder::factory()->create();

    expect(workOrderIdsMatching(['filterModel' => ['participants' => ['filterType' => 'set', 'values' => ['Laura Bianchi']]]]))
        ->toBe([$matching->id])
        ->and(workOrderIdsMatching(['filterModel' => ['participants' => ['filterType' => 'set', 'values' => [null]]]]))
        ->toBe([$empty->id]);
});

it('lists the distinct participant names, plus the blank entry when a work order has none', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));
    workOrderWithParticipant(User::factory()->create(['name' => 'Marco Rossi']));
    workOrderWithParticipant(User::factory()->create(['name' => 'Laura Bianchi']));
    WorkOrder::factory()->create();

    $values = $this->postJson('/api/tables/work-orders/values', ['columnId' => 'participants', 'limit' => 25])
        ->assertOk()
        ->json('data.values');

    expect(array_values(array_filter($values)))->toBe(['Laura Bianchi', 'Marco Rossi'])
        ->and($values)->toContain(null);
});

it('edits the participants from the cell: whoever stays keeps their position, a newcomer takes the first free one', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny', 'update']));
    $staying = User::factory()->create();
    $leaving = User::factory()->create();
    $newcomer = User::factory()->create();
    $workOrder = WorkOrder::factory()->create();
    $workOrder->participants()->attach([$leaving->id => ['position' => 1], $staying->id => ['position' => 2]]);

    $this->patchJson("/api/tables/work-orders/rows/{$workOrder->id}", ['column' => 'participants', 'value' => [$staying->id, $newcomer->id]])
        ->assertOk();

    expect($workOrder->fresh()->participants->mapWithKeys(static fn (User $user): array => [$user->id => $user->pivot->position])->all())
        ->toBe([$newcomer->id => 1, $staying->id => 2]);
});

it('clears the participants from the cell', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny', 'update']));
    $workOrder = workOrderWithParticipant(User::factory()->create());

    $this->patchJson("/api/tables/work-orders/rows/{$workOrder->id}", ['column' => 'participants', 'value' => []])->assertOk();

    expect($workOrder->fresh()->participants)->toBeEmpty();
});

it('refuses the participants cell edit without the update permission', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));
    $workOrder = WorkOrder::factory()->create();

    $this->patchJson("/api/tables/work-orders/rows/{$workOrder->id}", ['column' => 'participants', 'value' => [User::factory()->create()->id]])
        ->assertForbidden();

    expect($workOrder->fresh()->participants)->toBeEmpty();
});

it('refuses an unknown advanced filter value shape on the supervisors filter', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));

    $this->postJson('/api/tables/work-orders/rows', ['startRow' => 0, 'endRow' => 50, 'advancedFilters' => ['supervisors' => 'not-a-list']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('advancedFilters.supervisors');
});
