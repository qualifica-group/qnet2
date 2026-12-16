<?php

use App\Enums\TaskStatusSystemKey;
use App\Models\Task;
use App\Models\TaskCategory;
use App\Models\TaskImportance;
use App\Models\TaskPriority;
use App\Models\TaskStatus;
use App\Models\TaskType;
use App\Models\TimeEntry;
use App\Models\WorkOrder;
use App\Models\WorkOrderStage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| A new segnatempo is also a completed Task (spec 0462, AC-001..AC-008)
|--------------------------------------------------------------------------
*/

it('AC-001: a voce without task_id creates a closed task mirroring it, assigned to its owner, silently', function () {
    Notification::fake();
    TaskPriority::factory()->create(['is_active' => true]);
    TaskImportance::factory()->create(['is_active' => true]);
    $actor = trackingActorWith(['create', 'view']);
    $workOrder = WorkOrder::factory()->create();
    $stage = WorkOrderStage::factory()->forWorkOrder($workOrder)->create();
    $category = TaskCategory::factory()->create();
    Sanctum::actingAs($actor);

    $id = $this->postJson('/api/time-entries', trackingPayload([
        'title' => 'Sopralluogo',
        'date' => '2026-12-10',
        'start_time' => '09:00',
        'end_time' => '10:30',
        'minutes' => 90,
        'work_order_id' => $workOrder->id,
        'work_order_stage_id' => $stage->id,
        'task_category_id' => $category->id,
    ]))->assertCreated()->assertJsonPath('data.owns_task', true)->json('data.id');

    $entry = TimeEntry::query()->findOrFail($id);
    $task = Task::query()->with(['taskStatus', 'assignees'])->findOrFail($entry->task_id);

    expect($entry->owns_task)->toBeTrue()
        ->and($task->title)->toBe('Sopralluogo')
        ->and($task->task_type_id)->toBe($entry->task_type_id)
        ->and($task->task_category_id)->toBe($category->id)
        ->and($task->work_order_id)->toBe($workOrder->id)
        ->and($task->registry_id)->toBe($entry->registry_id)
        ->and($task->work_order_stage_id)->toBe($stage->id)
        ->and($task->taskStatus->system_key)->toBe(TaskStatusSystemKey::ClosedPositive)
        ->and($task->start_date->toDateString())->toBe('2026-12-10')
        ->and($task->end_date->toDateString())->toBe('2026-12-10')
        ->and($task->completion_date->toDateString())->toBe('2026-12-10')
        ->and(substr((string) $task->start_time, 0, 5))->toBe('09:00')
        ->and($task->estimated_minutes)->toBe(90)
        ->and($task->creator_id)->toBe($actor->id)
        // REQUIREMENT CHANGED (spec 0462 D-12): the registrant is the requester.
        ->and($task->requester_id)->toBe($actor->id)
        ->and($task->task_priority_id)->not->toBeNull()
        ->and($task->task_importance_id)->not->toBeNull()
        ->and($task->assignees->pluck('id')->all())->toBe([$actor->id]);

    Notification::assertNothingSent();
});

it('AC-002: a voce registered for another user has the registrant as creator and the owner as assignee', function () {
    $admin = trackingActorWith(['create', 'view', 'manageAll']);
    $owner = trackingActorWith(['create']);
    Sanctum::actingAs($admin);

    $id = $this->postJson('/api/time-entries', trackingPayload(['user_id' => $owner->id]))->assertCreated()->json('data.id');

    $task = Task::query()->with('assignees')->findOrFail(TimeEntry::query()->findOrFail($id)->task_id);

    expect($task->creator_id)->toBe($admin->id)
        ->and($task->requester_id)->toBe($admin->id)
        ->and($task->assignees->pluck('id')->all())->toBe([$owner->id]);
});

it('AC-003: a voce with task_id links that task and creates no other', function () {
    $actor = trackingActorWith(['create', 'view']);
    $task = Task::factory()->forCreator($actor)->create();
    Sanctum::actingAs($actor);

    $before = Task::query()->count();

    $this->postJson('/api/time-entries', trackingPayload(['task_id' => $task->id]))
        ->assertCreated()
        ->assertJsonPath('data.task.id', $task->id)
        ->assertJsonPath('data.owns_task', false);

    expect(Task::query()->count())->toBe($before);
});

it('AC-004: a refused voce leaves no task behind', function () {
    $actor = trackingActorWith(['create']);
    $workOrder = WorkOrder::factory()->create();
    $closedStage = WorkOrderStage::factory()->forWorkOrder($workOrder)->closed()->create();
    Sanctum::actingAs($actor);

    $before = Task::query()->count();

    $this->postJson('/api/time-entries', trackingPayload([
        'work_order_id' => $workOrder->id,
        'work_order_stage_id' => $closedStage->id,
    ]))->assertUnprocessable();

    expect(Task::query()->count())->toBe($before)
        ->and(TimeEntry::query()->count())->toBe(0);
});

it('AC-005: editing a voce that owns its task edits the task too, with task_id null or its own', function () {
    $actor = trackingActorWith(['create', 'view', 'update']);
    $workOrder = WorkOrder::factory()->create();
    $category = TaskCategory::factory()->create();
    Sanctum::actingAs($actor);

    $payload = trackingPayload();
    $id = $this->postJson('/api/time-entries', $payload)->assertCreated()->json('data.id');
    $taskId = TimeEntry::query()->findOrFail($id)->task_id;
    $newType = TaskType::factory()->create();

    $update = [
        ...$payload,
        'title' => 'Riunione di avanzamento',
        'task_type_id' => $newType->id,
        'date' => '2026-12-11',
        'start_time' => '14:00',
        'end_time' => '15:00',
        'minutes' => 60,
        'work_order_id' => $workOrder->id,
        'task_category_id' => $category->id,
    ];

    $this->putJson("/api/time-entries/{$id}", [...$update, 'task_id' => null])
        ->assertOk()
        ->assertJsonPath('data.title', 'Riunione di avanzamento')
        ->assertJsonPath('data.task.id', $taskId)
        ->assertJsonPath('data.owns_task', true);

    $task = Task::query()->findOrFail($taskId);
    expect($task->title)->toBe('Riunione di avanzamento')
        ->and($task->task_type_id)->toBe($newType->id)
        ->and($task->work_order_id)->toBe($workOrder->id)
        ->and($task->task_category_id)->toBe($category->id)
        ->and($task->completion_date->toDateString())->toBe('2026-12-11')
        ->and($task->estimated_minutes)->toBe(60);

    $this->putJson("/api/time-entries/{$id}", [...$update, 'title' => 'Riunione finale', 'task_id' => $taskId])
        ->assertOk()
        ->assertJsonPath('data.title', 'Riunione finale');

    expect($task->fresh()->title)->toBe('Riunione finale');

    $otherTask = Task::factory()->forCreator($actor)->create();
    $this->putJson("/api/time-entries/{$id}", [...$update, 'task_id' => $otherTask->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('task_id');
});

it('AC-006: deleting a voce that owns its task deletes the task, unless another voce sits on it', function () {
    $actor = trackingActorWith(['create', 'view', 'delete']);
    Sanctum::actingAs($actor);

    $soleId = $this->postJson('/api/time-entries', trackingPayload())->json('data.id');
    $soleTaskId = TimeEntry::query()->findOrFail($soleId)->task_id;

    $sharedId = $this->postJson('/api/time-entries', trackingPayload())->json('data.id');
    $sharedTaskId = TimeEntry::query()->findOrFail($sharedId)->task_id;
    TimeEntry::factory()->forUser($actor)->create(['task_id' => $sharedTaskId]);

    $this->deleteJson("/api/time-entries/{$soleId}")->assertOk();
    $this->deleteJson("/api/time-entries/{$sharedId}")->assertOk();

    expect(Task::query()->find($soleTaskId))->toBeNull()
        ->and(Task::query()->find($sharedTaskId))->not->toBeNull();
});

it('AC-007: once the task is reopened, a PATCH of title and type reaches the voce that owns it, not the other voci', function () {
    trackingActorWith([]);
    $actor = taskActorWith(['viewAny', 'view', 'update']);
    $actor->givePermissionTo(['time-entries.create', 'time-entries.view']);
    Sanctum::actingAs($actor);

    $id = $this->postJson('/api/time-entries', trackingPayload(['title' => 'Vecchio titolo']))->json('data.id');
    $taskId = TimeEntry::query()->findOrFail($id)->task_id;
    $other = TimeEntry::factory()->forUser($actor)->create(['task_id' => $taskId, 'title' => 'Altra voce']);
    $newType = TaskType::factory()->create();
    // A closed task is frozen (spec 0116 D-7): only a reopened one takes a new title.
    Task::query()->whereKey($taskId)->update(['task_status_id' => TaskStatus::query()->where('system_key', TaskStatusSystemKey::Open->value)->value('id')]);

    $this->patchJson("/api/tasks/{$taskId}", ['title' => 'Nuovo titolo', 'task_type_id' => $newType->id])->assertOk();

    expect(TimeEntry::query()->findOrFail($id)->only(['title', 'task_type_id']))->toBe(['title' => 'Nuovo titolo', 'task_type_id' => $newType->id])
        ->and($other->fresh()->title)->toBe('Altra voce');
});

it('AC-008: a voce that owns its task counts as linked only with a commessa', function () {
    $actor = trackingActorWith(['create']);
    $workOrder = WorkOrder::factory()->create();
    Sanctum::actingAs($actor);

    $freeId = $this->postJson('/api/time-entries', trackingPayload())->json('data.id');
    $commessaId = $this->postJson('/api/time-entries', trackingPayload(['work_order_id' => $workOrder->id]))->json('data.id');
    $linked = TimeEntry::factory()->forUser($actor)->create(['task_id' => Task::factory()->forCreator($actor)->create()->id]);

    expect(TimeEntry::query()->findOrFail($freeId)->isLinkedToTaskOrWorkOrder())->toBeFalse()
        ->and(TimeEntry::query()->findOrFail($commessaId)->isLinkedToTaskOrWorkOrder())->toBeTrue()
        ->and($linked->isLinkedToTaskOrWorkOrder())->toBeTrue();
});

it('D-12: without a default priority or importance the task takes the first active one, never null', function () {
    TaskPriority::query()->update(['is_default' => false]);
    TaskImportance::query()->update(['is_default' => false]);
    $priority = TaskPriority::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->first()
        ?? TaskPriority::factory()->create(['is_active' => true]);
    $importance = TaskImportance::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->first()
        ?? TaskImportance::factory()->create(['is_active' => true]);
    $actor = trackingActorWith(['create', 'view']);
    Sanctum::actingAs($actor);

    $id = $this->postJson('/api/time-entries', trackingPayload())->assertCreated()->json('data.id');

    $task = Task::query()->findOrFail(TimeEntry::query()->findOrFail($id)->task_id);

    expect($task->task_priority_id)->toBe($priority->id)
        ->and($task->task_importance_id)->toBe($importance->id)
        ->and($task->requester_id)->toBe($actor->id);
});

it('D-12: editing the voce keeps the task requester', function () {
    $admin = trackingActorWith(['create', 'view', 'update', 'manageAll']);
    $owner = trackingActorWith(['create', 'view', 'update']);
    $payload = trackingPayload(['user_id' => $owner->id]);
    Sanctum::actingAs($admin);
    $id = $this->postJson('/api/time-entries', $payload)->assertCreated()->json('data.id');

    Sanctum::actingAs($owner);
    $this->putJson("/api/time-entries/{$id}", [...array_diff_key($payload, ['user_id' => true]), 'title' => 'Nuovo titolo', 'task_id' => null])->assertOk();

    $task = Task::query()->findOrFail(TimeEntry::query()->findOrFail($id)->task_id);

    expect($task->title)->toBe('Nuovo titolo')
        ->and($task->requester_id)->toBe($admin->id);
});

it('D-14: the voce note is the task description, and follows the voce', function () {
    $actor = trackingActorWith(['create', 'view', 'update']);
    Sanctum::actingAs($actor);
    $payload = trackingPayload(['notes' => 'Analisi del capitolato']);

    $id = $this->postJson('/api/time-entries', $payload)->assertCreated()->json('data.id');
    $taskId = TimeEntry::query()->findOrFail($id)->task_id;

    expect(Task::query()->findOrFail($taskId)->description)->toBe('Analisi del capitolato');

    $this->putJson("/api/time-entries/{$id}", [...$payload, 'notes' => 'Analisi e preventivo', 'task_id' => null])->assertOk();

    expect(Task::query()->findOrFail($taskId)->description)->toBe('Analisi e preventivo');
});
