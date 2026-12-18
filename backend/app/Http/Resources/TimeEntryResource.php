<?php

namespace App\Http\Resources;

use App\Models\Task;
use App\Models\TaskCategory;
use App\Models\TaskType;
use App\Models\TimeEntry;
use App\Models\WorkOrder;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * TimeEntry shape (spec 0122, data_contract SHAPE TimeEntry), reused by
 * store/show/update and by the Task-scoped list/create (D-9).
 *
 * `permissions` is computed server-side for the CURRENT user via
 * TimeEntryPolicy (D-8's ownership rule), mirroring NoteResource's own
 * `can` block — the UI hides actions off it, the backend still re-checks on
 * every write (defense in depth, security.md).
 *
 * Every relation this resource reads is assumed eager-loaded by the caller
 * (TimeEntryService::loadDetail()) — nothing here triggers a lazy load
 * (backend.md §3, `preventLazyLoading`).
 *
 * @mixin TimeEntry
 */
class TimeEntryResource extends JsonResource
{
    /** Spec 0460 D-4: `cost_cents` is emitted only when the caller attached it (actor holds `time-entries.viewCost`). */
    private bool $hasCost = false;

    private ?int $costCents = null;

    /** Attaches the voce's cost (null = not available), see TimeEntryCostCalculator. */
    public function withCost(?int $costCents): static
    {
        $this->hasCost = true;
        $this->costCents = $costCents;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var TimeEntry $entry */
        $entry = $this->resource;
        $user = $request->user();

        return [
            'id' => $entry->id,
            'user' => $this->nameRef($entry->user),
            'date' => $this->formatDate($entry->date),
            'title' => $entry->title,
            'task_type' => $this->badgeRef($entry->taskType),
            'task_category' => $this->badgeRef($entry->taskCategory),
            'start_time' => $this->formatTime($entry->start_time),
            'end_time' => $this->formatTime($entry->end_time),
            'minutes' => $entry->minutes,
            'notes' => $entry->notes,
            'cost_cents' => $this->when($this->hasCost, $this->costCents),
            'registry' => $this->nameRef($entry->registry),
            'opportunity' => $this->nameRef($entry->opportunity),
            'work_order' => $this->workOrderRef($entry->workOrder),
            'task' => $this->taskRef($entry->task),
            // Spec 0462, D-7: the voce created this Task and drives it.
            'owns_task' => $entry->ownsTask(),
            'work_order_stage' => $this->nameRef($entry->workOrderStage),
            'created_at' => $entry->created_at?->toIso8601String(),
            'updated_at' => $entry->updated_at?->toIso8601String(),
            'permissions' => [
                // The period table opens the read-only detail off this one (user request 2026-12-15).
                'view' => $user !== null && $user->can('view', $entry),
                'update' => $user !== null && $user->can('update', $entry),
                'delete' => $user !== null && $user->can('delete', $entry),
            ],
        ];
    }

    /**
     * @return array{id: int, name: string, color: string|null, icon: string|null}|null
     */
    private function badgeRef(TaskType|TaskCategory|null $badge): ?array
    {
        if ($badge === null) {
            return null;
        }

        return [
            'id' => $badge->id,
            'name' => $badge->name,
            'color' => $badge->color,
            'icon' => $badge->icon,
        ];
    }

    /**
     * @return array{id: int, code: string, title: string}|null
     */
    private function workOrderRef(?WorkOrder $workOrder): ?array
    {
        if ($workOrder === null) {
            return null;
        }

        return ['id' => $workOrder->id, 'code' => $workOrder->code, 'title' => $workOrder->title];
    }

    /**
     * @return array{id: int, title: string}|null
     */
    private function taskRef(?Task $task): ?array
    {
        if ($task === null) {
            return null;
        }

        return ['id' => $task->id, 'title' => $task->title];
    }

    /**
     * @return array{id: int, name: string}|null
     */
    private function nameRef(?Model $related): ?array
    {
        return $related === null ? null : ['id' => $related->id, 'name' => $related->name];
    }

    /**
     * `Y-m-d`, the shape the data_contract declares (same reasoning as
     * TaskResource::formatDate — the `date:Y-m-d` cast governs the MODEL's
     * own serialization, not what a Resource hands to json_encode).
     */
    private function formatDate(?CarbonInterface $date): ?string
    {
        return $date?->format('Y-m-d');
    }

    /**
     * `H:i`, the shape the form submits and MySQL/SQLite may not echo back
     * identically (same reasoning as TaskResource::formatTime).
     */
    private function formatTime(?string $time): ?string
    {
        return $time === null || $time === '' ? null : substr($time, 0, 5);
    }
}
