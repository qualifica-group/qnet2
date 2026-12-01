<?php

use App\Models\Opportunity;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderStage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| A voce's record links follow its task's (spec 0443, AC-001..AC-004)
|--------------------------------------------------------------------------
*/

/**
 * @return array{registry_id: int|null, opportunity_id: int|null, work_order_id: int|null}
 */
function taskRecordLinks(Task $task): array
{
    return $task->fresh()->only(['registry_id', 'opportunity_id', 'work_order_id']);
}

it('AC-001: linking a commessa to a task realigns every voce of that task, leaving other voci untouched', function () {
    $actor = taskActorWith(['viewAny', 'view', 'update']);
    $workOrder = WorkOrder::factory()->create();

    $task = Task::factory()->forCreator($actor)->create(['work_order_id' => null]);
    $entryOne = TimeEntry::factory()->forUser($actor)->create(['task_id' => $task->id]);
    $entryTwo = TimeEntry::factory()->forUser(User::factory()->create())->create(['task_id' => $task->id]);

    $otherTask = Task::factory()->forCreator($actor)->create(['work_order_id' => null]);
    $otherEntry = TimeEntry::factory()->forUser($actor)->create(['task_id' => $otherTask->id]);
    $standaloneEntry = TimeEntry::factory()->forUser($actor)->create(['task_id' => null]);

    Sanctum::actingAs($actor);

    $this->patchJson("/api/tasks/{$task->id}", ['work_order_id' => $workOrder->id])->assertOk();

    $links = taskRecordLinks($task);

    expect($links['work_order_id'])->toBe($workOrder->id)
        ->and($entryOne->fresh()->only(array_keys($links)))->toBe($links)
        ->and($entryTwo->fresh()->only(array_keys($links)))->toBe($links)
        ->and($otherEntry->fresh()->work_order_id)->toBeNull()
        ->and($standaloneEntry->fresh()->work_order_id)->toBeNull();
});

it('AC-002: changing the task\'s opportunity, or removing its commessa, realigns its voci', function () {
    $actor = taskActorWith(['viewAny', 'view', 'update']);
    $opportunity = Opportunity::factory()->create();
    $otherOpportunity = Opportunity::factory()->create();

    $task = Task::factory()->forCreator($actor)->create(['opportunity_id' => $opportunity->id, 'registry_id' => $opportunity->registry_id]);
    $entry = TimeEntry::factory()->forUser($actor)->create(['task_id' => $task->id, 'opportunity_id' => $opportunity->id, 'registry_id' => $opportunity->registry_id]);

    $workOrder = WorkOrder::factory()->create();
    $commessaTask = Task::factory()->forCreator($actor)->create(['work_order_id' => $workOrder->id]);
    $commessaEntry = TimeEntry::factory()->forUser($actor)->create(['task_id' => $commessaTask->id, 'work_order_id' => $workOrder->id]);

    Sanctum::actingAs($actor);

    $this->patchJson("/api/tasks/{$task->id}", ['opportunity_id' => $otherOpportunity->id])->assertOk();
    $this->patchJson("/api/tasks/{$commessaTask->id}", ['work_order_id' => null])->assertOk();

    $links = taskRecordLinks($task);

    expect($links['opportunity_id'])->toBe($otherOpportunity->id)
        ->and($entry->fresh()->only(array_keys($links)))->toBe($links)
        ->and($commessaEntry->fresh()->work_order_id)->toBeNull();
});

it('AC-003: a PATCH that touches none of the three links leaves the voci as they are', function () {
    $actor = taskActorWith(['viewAny', 'view', 'update']);
    $workOrder = WorkOrder::factory()->create();

    $task = Task::factory()->forCreator($actor)->create(['work_order_id' => null]);
    $driftedEntry = TimeEntry::factory()->forUser($actor)->create(['task_id' => $task->id, 'work_order_id' => $workOrder->id]);

    Sanctum::actingAs($actor);

    $this->patchJson("/api/tasks/{$task->id}", ['title' => 'Renamed task'])->assertOk();

    expect($driftedEntry->fresh()->work_order_id)->toBe($workOrder->id);
});

it('AC-004: the catch-up migration aligns drifted voci with their task, leaving fase and the rest untouched', function () {
    /** @var Migration $migration */
    $migration = require database_path('migrations/2026_12_31_100000_realign_time_entry_links_with_tasks.php');

    $workOrder = WorkOrder::factory()->create();
    $stage = WorkOrderStage::factory()->forWorkOrder($workOrder)->create();

    $task = Task::factory()->create(['work_order_id' => $workOrder->id]);
    $driftedEntry = TimeEntry::factory()->create(['task_id' => $task->id, 'work_order_id' => null, 'registry_id' => null, 'work_order_stage_id' => $stage->id]);

    $alignedTask = Task::factory()->create(['work_order_id' => null]);
    $alignedEntry = TimeEntry::factory()->create(['task_id' => $alignedTask->id]);
    $standaloneEntry = TimeEntry::factory()->create(['task_id' => null, 'work_order_id' => $workOrder->id]);

    $migration->up();

    $links = taskRecordLinks($task);

    expect($driftedEntry->fresh()->only(array_keys($links)))->toBe($links)
        ->and($driftedEntry->fresh()->work_order_stage_id)->toBe($stage->id)
        ->and($alignedEntry->fresh()->only(array_keys($links)))->toBe(taskRecordLinks($alignedTask))
        ->and($standaloneEntry->fresh()->work_order_id)->toBe($workOrder->id);
});
