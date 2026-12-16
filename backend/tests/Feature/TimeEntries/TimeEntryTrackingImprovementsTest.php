<?php

use App\Models\Task;
use App\Models\TaskCategory;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Spec 0460: mandatory note (D-5) and task category on the voci (D-7/D-8)
|--------------------------------------------------------------------------
*/

dataset('invalidNotes', [
    'absent' => [null],
    'empty' => [''],
    'nine characters' => ['123456789'],
    'nine characters padded with spaces' => ['   123456789   '],
    'only spaces' => ['          '],
]);

/**
 * @return array{0: User, 1: array<int, Task>}
 */
function completionScenario(int $taskCount = 1): array
{
    $actor = taskCompletionActorWith(['complete']);
    $tasks = Task::factory()->count($taskCount)->forCreator($actor)->create()->all();
    Sanctum::actingAs($actor);

    return [$actor, $tasks];
}

// ---------------------------------------------------------------------------
// AC-001 — POST /api/time-entries
// ---------------------------------------------------------------------------

it('AC-001: POST /api/time-entries rejects a missing or too short note on notes, creating nothing', function (?string $notes) {
    Sanctum::actingAs(trackingActorWith(['create']));
    $payload = trackingPayload();
    $notes === null ? $payload = array_diff_key($payload, ['notes' => 1]) : $payload['notes'] = $notes;

    $this->postJson('/api/time-entries', $payload)->assertUnprocessable()->assertJsonValidationErrors('notes');

    $this->assertDatabaseCount('time_entries', 0);
})->with('invalidNotes');

it('AC-001: a note of exactly 10 characters creates the voce, also when padded with spaces', function (string $notes) {
    Sanctum::actingAs(trackingActorWith(['create']));

    $this->postJson('/api/time-entries', trackingPayload(['notes' => $notes]))->assertCreated();

    $this->assertDatabaseCount('time_entries', 1);
})->with(['plain' => ['1234567890'], 'padded' => ['  1234567890  ']]);

it('AC-001: a note over 5000 characters is 422', function () {
    Sanctum::actingAs(trackingActorWith(['create']));

    $this->postJson('/api/time-entries', trackingPayload(['notes' => str_repeat('a', 5001)]))
        ->assertUnprocessable()->assertJsonValidationErrors('notes');
});

// ---------------------------------------------------------------------------
// AC-002 — the other write paths
// ---------------------------------------------------------------------------

// REQUIREMENT CHANGED (spec 0462 D-13): a voce registered from a task needs no note.
it('AC-002: POST /api/tasks/{task}/time-entries accepts a voce without a note', function () {
    $actor = trackingActorWith(['create']);
    Permission::findOrCreate('tasks.view');
    $actor->givePermissionTo('tasks.view');
    $task = Task::factory()->create();
    $task->assignees()->attach($actor->id);
    Sanctum::actingAs($actor);
    $payload = ['date' => '2026-09-14', 'task_type_id' => trackingPayload()['task_type_id'], 'minutes' => 30];

    $this->postJson("/api/tasks/{$task->id}/time-entries", $payload)->assertCreated()->assertJsonPath('data.notes', null);
    $this->postJson("/api/tasks/{$task->id}/time-entries", [...$payload, 'notes' => 'ok'])->assertCreated();
    $this->postJson("/api/tasks/{$task->id}/time-entries", [...$payload, 'notes' => str_repeat('a', 5001)])
        ->assertUnprocessable()->assertJsonValidationErrors('notes');
});

it('AC-002: completing a task with time_entry accepts a voce without a note', function () {
    [, [$task]] = completionScenario();
    $entry = array_diff_key(validTimeEntryPayload(), ['notes' => 1]);

    $this->postJson("/api/tasks/{$task->id}/complete", ['time_entry' => $entry])->assertOk();

    expect(TimeEntry::query()->sole()->notes)->toBeNull();
});

it('AC-002: the bulk completion accepts a voce without a note', function () {
    [, $tasks] = completionScenario(2);
    $entry = array_diff_key(validTimeEntryPayload(['minutes' => 20]), ['notes' => 1]);
    $shares = array_map(fn (Task $task): array => ['task_id' => $task->id, 'minutes' => 10], $tasks);
    $payload = ['action' => 'complete', 'task_ids' => array_map(fn (Task $task): int => $task->id, $tasks), 'time_entry_shares' => $shares];

    $this->postJson('/api/tasks/bulk', [...$payload, 'time_entry' => $entry])->assertOk();

    $this->assertDatabaseCount('time_entries', 2);
});

it('AC-002: the console bulk completion accepts a short note', function () {
    [$actor, $tasks] = completionScenario(2);
    $ids = implode(',', array_map(fn (Task $task): int => $task->id, $tasks));

    $type = trackingPayload()['task_type_id'];

    $this->artisan('tasks:bulk-complete', ['ids' => $ids, 'minutes' => 20, '--user' => $actor->email, '--type' => $type, '--notes' => 'corta', '--force' => true])
        ->assertSuccessful();

    $this->assertDatabaseCount('time_entries', 2);
});

it('D-13: PUT of a voce registered on a task accepts it without a note; unlinking it requires one', function () {
    $actor = trackingActorWith(['create', 'update']);
    $task = Task::factory()->forCreator($actor)->create();
    $entry = TimeEntry::factory()->forUser($actor)->create(['notes' => null, 'task_id' => $task->id]);
    Sanctum::actingAs($actor);
    $payload = array_diff_key(trackingPayload(), ['notes' => 1]);

    $this->putJson("/api/time-entries/{$entry->id}", [...$payload, 'task_id' => $task->id])->assertOk();
    $this->putJson("/api/time-entries/{$entry->id}", [...$payload, 'task_id' => null])
        ->assertUnprocessable()->assertJsonValidationErrors('notes');
});

// ---------------------------------------------------------------------------
// AC-003 — PUT
// ---------------------------------------------------------------------------

it('AC-003: PUT without a note, or with a short one, is 422 on notes and leaves the voce as it was', function (?string $notes) {
    $actor = trackingActorWith(['update']);
    $entry = TimeEntry::factory()->forUser($actor)->create(['notes' => null]);
    Sanctum::actingAs($actor);
    $payload = trackingPayload();
    $notes === null ? $payload = array_diff_key($payload, ['notes' => 1]) : $payload['notes'] = $notes;

    $this->putJson("/api/time-entries/{$entry->id}", $payload)->assertUnprocessable()->assertJsonValidationErrors('notes');

    expect($entry->fresh()->notes)->toBeNull();
})->with('invalidNotes');

it('AC-003: PUT with a valid note updates the voce', function () {
    $actor = trackingActorWith(['update']);
    $entry = TimeEntry::factory()->forUser($actor)->create(['notes' => null]);
    Sanctum::actingAs($actor);

    $this->putJson("/api/time-entries/{$entry->id}", trackingPayload(['notes' => 'Nota completata']))->assertOk();

    expect($entry->fresh()->notes)->toBe('Nota completata');
});

// ---------------------------------------------------------------------------
// AC-004 — category on a free voce
// ---------------------------------------------------------------------------

it('AC-004: an active category on a voce without task_id is saved and exposed as task_category', function () {
    Sanctum::actingAs(trackingActorWith(['create']));
    $category = TaskCategory::factory()->create(['icon' => 'wrench']);

    $response = $this->postJson('/api/time-entries', trackingPayload(['task_category_id' => $category->id]))->assertCreated();

    expect($response->json('data.task_category'))->toBe(['id' => $category->id, 'name' => $category->name, 'color' => $category->color, 'icon' => 'wrench']);
    $this->assertDatabaseHas('time_entries', ['id' => $response->json('data.id'), 'task_category_id' => $category->id]);
});

it('AC-004: a deactivated category is 422 on task_category_id', function () {
    Sanctum::actingAs(trackingActorWith(['create']));
    $category = TaskCategory::factory()->create(['is_active' => false]);

    $this->postJson('/api/time-entries', trackingPayload(['task_category_id' => $category->id]))
        ->assertUnprocessable()->assertJsonValidationErrors('task_category_id');
});

it('AC-004: without category the voce has task_category null', function () {
    Sanctum::actingAs(trackingActorWith(['create']));

    $response = $this->postJson('/api/time-entries', trackingPayload())->assertCreated();

    expect($response->json('data.task_category'))->toBeNull();
});

// ---------------------------------------------------------------------------
// AC-005 — category follows the task
// ---------------------------------------------------------------------------

it('AC-005: with task_id the task category wins over the submitted one, a task without category clears it', function () {
    $actor = trackingActorWith(['create']);
    [$taskCategory, $other] = TaskCategory::factory()->count(2)->create();
    $categorized = Task::factory()->forCreator($actor)->create(['task_category_id' => $taskCategory->id]);
    $plain = Task::factory()->forCreator($actor)->create(['task_category_id' => null]);
    Sanctum::actingAs($actor);

    $first = $this->postJson('/api/time-entries', trackingPayload(['task_id' => $categorized->id, 'task_category_id' => $other->id]))->assertCreated();
    $second = $this->postJson('/api/time-entries', trackingPayload(['task_id' => $plain->id, 'task_category_id' => $other->id]))->assertCreated();

    expect($first->json('data.task_category.id'))->toBe($taskCategory->id)
        ->and($second->json('data.task_category'))->toBeNull();
});

it('AC-005: changing the category of a task realigns all its voci and no others', function () {
    $actor = trackingActorWith(['create']);
    $editor = taskActorWith(['viewAny', 'view', 'update']);
    [$before, $after] = TaskCategory::factory()->count(2)->create();
    $task = Task::factory()->forCreator($editor)->create(['task_category_id' => $before->id]);
    $mine = TimeEntry::factory()->forUser($actor)->create(['task_id' => $task->id, 'task_category_id' => $before->id]);
    $theirs = TimeEntry::factory()->forUser($editor)->create(['task_id' => $task->id, 'task_category_id' => $before->id]);
    $free = TimeEntry::factory()->forUser($actor)->create(['task_id' => null, 'task_category_id' => $before->id]);
    Sanctum::actingAs($editor);

    $this->patchJson("/api/tasks/{$task->id}", ['task_category_id' => $after->id])->assertOk();
    $this->patchJson("/api/tasks/{$task->id}", ['task_category_id' => null])->assertOk();
    $this->patchJson("/api/tasks/{$task->id}", ['task_category_id' => $after->id])->assertOk();

    expect($mine->fresh()->task_category_id)->toBe($after->id)
        ->and($theirs->fresh()->task_category_id)->toBe($after->id)
        ->and($free->fresh()->task_category_id)->toBe($before->id);
});

// ---------------------------------------------------------------------------
// AC-010 — one-off catch-up of the migration
// ---------------------------------------------------------------------------

it('AC-010: the catch-up gives the voci of a task its current category and leaves the free voci without one', function () {
    $category = TaskCategory::factory()->create();
    $linked = Task::factory()->create(['task_category_id' => $category->id]);
    $uncategorized = Task::factory()->create(['task_category_id' => null]);
    $onLinked = TimeEntry::factory()->create(['task_id' => $linked->id, 'task_category_id' => null]);
    $onUncategorized = TimeEntry::factory()->create(['task_id' => $uncategorized->id, 'task_category_id' => null]);
    $free = TimeEntry::factory()->create(['task_id' => null, 'task_category_id' => null]);

    // The column already exists in the test schema: only the data part of the migration is exercised.
    $migration = require database_path('migrations/2027_01_19_100000_add_task_category_id_to_time_entries_table.php');
    $catchUp = new ReflectionMethod($migration, 'backfillFromTasks');
    $catchUp->invoke($migration);

    expect($onLinked->fresh()->task_category_id)->toBe($category->id)
        ->and($onUncategorized->fresh()->task_category_id)->toBeNull()
        ->and($free->fresh()->task_category_id)->toBeNull();
});
