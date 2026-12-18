<?php

declare(strict_types=1);

namespace App\Services\TimeEntries;

use App\Enums\TaskStatusSystemKey;
use App\Models\Task;
use App\Models\TaskImportance;
use App\Models\TaskPriority;
use App\Models\TaskStatus;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\Tasks\TaskDefaultLookupResolver;
use App\Services\Tasks\TaskStageGuard;
use App\Services\Tasks\TaskTimeEntryLinkRealigner;
use App\Services\Tasks\TaskTimeEntryStageRealigner;
use Illuminate\Database\Eloquent\Builder;

/**
 * Spec 0462: a voce created from the segnatempo is also a Task. This class
 * owns that Task's whole life from the voce's side — born closed alongside
 * the voce (D-1), kept equal to it on every update (D-3), deleted with it
 * (D-4). Every method runs inside TimeEntryService's own write transaction,
 * after TimeEntryLinkResolver has already validated the voce's links, so a
 * refusal there never leaves a Task behind.
 *
 * No notification is ever sent from here (D-2): the Task records work the
 * owner already did, there is nobody to tell.
 */
final class TimeEntryOwnTask
{
    public function __construct(
        private readonly TaskDefaultLookupResolver $defaultLookups,
        private readonly TaskStageGuard $stageGuard,
        private readonly TaskTimeEntryLinkRealigner $linkRealigner,
        private readonly TaskTimeEntryStageRealigner $stageRealigner,
    ) {}

    /**
     * D-1: creates the closed Task mirroring $entry (links already applied,
     * not yet saved) and points $entry at it. D-12: every field a Task form
     * requires is filled — the registrant is both creator and requester.
     */
    public function create(TimeEntry $entry, User $actor): void
    {
        // Step 1: the Task mirrors the voce and is born closed.
        $task = new Task;
        $this->mirror($task, $entry);
        $task->creator_id = $actor->id;
        $task->requester_id = $actor->id;
        $task->task_status_id = $this->closedPositiveStatusId();
        $task->task_priority_id = $this->defaultLookups->taskPriorityId() ?? $this->firstActiveId(TaskPriority::query());
        $task->task_importance_id = $this->defaultLookups->taskImportanceId() ?? $this->firstActiveId(TaskImportance::query());
        $this->stageGuard->applyOnCreate($task);
        $task->save();

        // Step 2: the voce's owner is the one who did the work.
        $task->assignees()->sync([$entry->user_id]);

        // Step 3: the voce now owns it.
        $entry->task_id = $task->id;
        $entry->owns_task = true;
    }

    /**
     * D-3: copies the saved $entry onto its own Task; any other voce on that
     * Task follows its links and fase, as it would after a Task PATCH.
     */
    public function sync(TimeEntry $entry): void
    {
        $task = Task::query()->findOrFail($entry->task_id);
        $this->mirror($task, $entry);
        $this->stageGuard->applyOnUpdate($task, $task->isDirty('work_order_stage_id'));
        $task->save();

        $this->stageRealigner->realignIfMoved($task);
        $this->linkRealigner->realignIfChanged($task);
    }

    /**
     * D-4: called once $entry is deleted. The Task goes too, unless another
     * voce or a sub-task now depends on it.
     */
    public function deleteAfter(TimeEntry $entry): void
    {
        $task = Task::query()->find($entry->task_id);

        if ($task === null || $task->subtasks()->exists() || TimeEntry::query()->where('task_id', $task->id)->exists()) {
            return;
        }

        $task->delete();
    }

    private function mirror(Task $task, TimeEntry $entry): void
    {
        $date = $entry->date->toDateString();

        $task->fill([
            'title' => $entry->title,
            'description' => $entry->notes,
            'task_type_id' => $entry->task_type_id,
            'task_category_id' => $entry->task_category_id,
            'registry_id' => $entry->registry_id,
            'opportunity_id' => $entry->opportunity_id,
            'work_order_id' => $entry->work_order_id,
            'work_order_stage_id' => $entry->work_order_stage_id,
            'start_date' => $date,
            'end_date' => $date,
            'completion_date' => $date,
            'start_time' => $entry->start_time,
            'end_time' => $entry->end_time,
            'estimated_minutes' => $entry->minutes,
        ]);
    }

    /**
     * D-12: priority and importance are required on a Task; without a default
     * row the first active one by order stands in for it.
     *
     * @param  Builder<TaskPriority|TaskImportance>  $query
     */
    private function firstActiveId(Builder $query): ?int
    {
        $id = $query->where('is_active', true)->orderBy('sort_order')->orderBy('id')->value('id');

        return $id === null ? null : (int) $id;
    }

    private function closedPositiveStatusId(): int
    {
        return (int) TaskStatus::query()->where('system_key', TaskStatusSystemKey::ClosedPositive->value)->value('id');
    }
}
