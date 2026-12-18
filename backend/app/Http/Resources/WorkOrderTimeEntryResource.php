<?php

namespace App\Http\Resources;

use App\Models\TaskCategory;
use App\Models\TaskType;
use App\Models\TimeEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A voce in the read-only segnatempo of a commessa (spec 0467): the
 * TimeEntryResource references without the record links (the commessa is
 * the one on screen) and without permissions (no action from here).
 * `cost_cents` only when the caller attached it (actor holds
 * `time-entries.viewCost`). Relations eager-loaded by
 * WorkOrderTimeEntryOverviewBuilder.
 *
 * @mixin TimeEntry
 */
class WorkOrderTimeEntryResource extends JsonResource
{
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

        return [
            'id' => $entry->id,
            'date' => $entry->date->format('Y-m-d'),
            'user' => ['id' => $entry->user->id, 'name' => $entry->user->name],
            'title' => $entry->title,
            'task_type' => $this->badgeRef($entry->taskType),
            'task_category' => $this->badgeRef($entry->taskCategory),
            'task' => $entry->task === null ? null : ['id' => $entry->task->id, 'title' => $entry->task->title],
            'work_order_stage' => $entry->workOrderStage === null
                ? null
                : ['id' => $entry->workOrderStage->id, 'name' => $entry->workOrderStage->name],
            'start_time' => $this->formatTime($entry->start_time),
            'end_time' => $this->formatTime($entry->end_time),
            'minutes' => $entry->minutes,
            'notes' => $entry->notes,
            'cost_cents' => $this->when($this->hasCost, $this->costCents),
        ];
    }

    /**
     * @return array{id: int, name: string, color: string|null, icon: string|null}|null
     */
    private function badgeRef(TaskType|TaskCategory|null $badge): ?array
    {
        return $badge === null
            ? null
            : ['id' => $badge->id, 'name' => $badge->name, 'color' => $badge->color, 'icon' => $badge->icon];
    }

    /** `H:i`, as TimeEntryResource::formatTime (MySQL/SQLite may echo seconds). */
    private function formatTime(?string $time): ?string
    {
        return $time === null || $time === '' ? null : substr($time, 0, 5);
    }
}
