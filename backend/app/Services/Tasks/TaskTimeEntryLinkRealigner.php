<?php

declare(strict_types=1);

namespace App\Services\Tasks;

use App\Models\Task;
use App\Models\TimeEntry;

/**
 * Spec 0443, D-1/D-2: a voce tied to a Task carries the Task's own record
 * links (spec 0122 D-5). `TimeEntryLinkResolver` imposes them at WRITE time;
 * this class keeps them aligned afterwards, whenever the Task's own client,
 * opportunity or commessa changes — and, since spec 0460 D-7, its category.
 *
 * Only the Task's OWN voci: every sub-task carries record links of its own,
 * so (unlike the fase, `TaskTimeEntryStageRealigner`) there is no subtree to
 * walk. One query-builder UPDATE, no per-voce activity log — the change is
 * already logged on the Task.
 */
final class TaskTimeEntryLinkRealigner
{
    private const array LINK_COLUMNS = ['registry_id', 'opportunity_id', 'work_order_id', 'task_category_id'];

    /**
     * Called by `App\Services\TaskService::update()` AFTER `$task->save()`,
     * gated on `wasChanged()`: an untouched PATCH never rewrites a voce.
     */
    public function realignIfChanged(Task $task): void
    {
        if (! $task->wasChanged(self::LINK_COLUMNS)) {
            return;
        }

        TimeEntry::query()->where('task_id', $task->id)->update($task->only(self::LINK_COLUMNS));
    }
}
