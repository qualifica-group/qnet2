<?php

namespace App\Models;

use App\DataObjects\TimeEntries\TimeEntryFilterData;
use App\Models\Abstracts\BaseModel;
use App\Models\Concerns\LogsModelActivity;
use Database\Factories\TimeEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Time entry (spec 0122, D-4): a single segnatempo row, owned by the user who
 * logged it. With `task_id` set, the server IMPOSES `title` and the three
 * record links from the Task (D-5) — this model stores whatever it is given
 * by the write path, the override itself lives in the Service layer.
 *
 * `owns_task` (spec 0462) is DELIBERATELY absent from #[Fillable]: set by
 * TimeEntryService when the voce creates its own Task, never client input.
 */
#[Fillable([
    'user_id',
    'date',
    'title',
    'task_type_id',
    'task_category_id',
    'start_time',
    'end_time',
    'minutes',
    'notes',
    'registry_id',
    'opportunity_id',
    'work_order_id',
    'task_id',
    'work_order_stage_id',
])]
class TimeEntry extends BaseModel
{
    /** @use HasFactory<TimeEntryFactory> */
    use HasFactory, LogsModelActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'minutes' => 'int',
            'owns_task' => 'boolean',
        ];
    }

    /**
     * The entry-level filters of the segnatempo (spec 0122, data_contract F:
     * task types, registries, opportunities, work orders, tasks), shared by
     * the day list and the report of all users (spec 0444).
     */
    #[Scope]
    protected function matchingEntryFilters(Builder $query, TimeEntryFilterData $filter): void
    {
        $query
            ->when($filter->taskTypeIds !== [], fn (Builder $query) => $query->whereIn('task_type_id', $filter->taskTypeIds))
            ->when($filter->registryIds !== [], fn (Builder $query) => $query->whereIn('registry_id', $filter->registryIds))
            ->when($filter->opportunityIds !== [], fn (Builder $query) => $query->whereIn('opportunity_id', $filter->opportunityIds))
            ->when($filter->workOrderIds !== [], fn (Builder $query) => $query->whereIn('work_order_id', $filter->workOrderIds))
            ->when($filter->taskIds !== [], fn (Builder $query) => $query->whereIn('task_id', $filter->taskIds));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<TaskType, $this>
     */
    public function taskType(): BelongsTo
    {
        return $this->belongsTo(TaskType::class);
    }

    /**
     * Spec 0460 D-7: imposed from the linked Task, optional on a free voce.
     *
     * @return BelongsTo<TaskCategory, $this>
     */
    public function taskCategory(): BelongsTo
    {
        return $this->belongsTo(TaskCategory::class);
    }

    /**
     * @return BelongsTo<Registry, $this>
     */
    public function registry(): BelongsTo
    {
        return $this->belongsTo(Registry::class);
    }

    /**
     * @return BelongsTo<Opportunity, $this>
     */
    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    /**
     * @return BelongsTo<WorkOrder, $this>
     */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Spec 0462, D-1/D-5: the voce created its linked Task and drives it.
     * Once that Task is deleted (`task_id` nulled by the FK) the voce is a
     * free one again.
     */
    public function ownsTask(): bool
    {
        return $this->owns_task && $this->task_id !== null;
    }

    /**
     * Spec 0462 D-13: the note is required on a voce of the segnatempo (free,
     * or owning its task); a voce registered on someone else's task needs none.
     */
    public function requiresNote(): bool
    {
        return $this->task_id === null || $this->owns_task;
    }

    /**
     * Whether the entry comes from a task or a work order (spec 0444 D-9):
     * the share counted by every segnatempo report. A voce that created its
     * own Task counts like a free one (spec 0462, D-6).
     */
    public function isLinkedToTaskOrWorkOrder(): bool
    {
        return ($this->task_id !== null && ! $this->owns_task) || $this->work_order_id !== null;
    }

    /**
     * The commessa "Fase" this voce follows (spec 0163 D-1, spec 0167 D-1):
     * with a linked Task, the effective fase of that task's own ROOT
     * (`App\Services\Tasks\TaskEffectiveStage`); otherwise an explicit
     * choice among the commessa's own open stages. With a Task, this column
     * is realigned whenever the task's own effective fase changes
     * (`App\Services\Tasks\TaskTimeEntryStageRealigner`, spec 0167 D-2) —
     * spec 0163's original "istantanea, mai risincronizzata" is retired.
     *
     * @return BelongsTo<WorkOrderStage, $this>
     */
    public function workOrderStage(): BelongsTo
    {
        return $this->belongsTo(WorkOrderStage::class);
    }
}
