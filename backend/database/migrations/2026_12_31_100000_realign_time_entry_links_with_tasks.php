<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Spec 0443, D-3: one-off catch-up of the voci whose record links drifted
 * from their Task's before `TaskTimeEntryLinkRealigner` existed (a commessa
 * linked to the Task after the voce was logged). Only the three record
 * links move; the fase stays as it is (spec 0167 D-3). Data-only: `down()`
 * cannot know the previous values and leaves the rows as they are.
 */
return new class extends Migration
{
    private const array LINK_COLUMNS = ['registry_id', 'opportunity_id', 'work_order_id'];

    public function up(): void
    {
        DB::table('time_entries')
            ->join('tasks', 'tasks.id', '=', 'time_entries.task_id')
            ->where(fn (Builder $query) => $this->anyLinkDiffers($query))
            ->distinct()
            ->pluck('time_entries.task_id')
            ->chunk(500)
            ->each(fn ($taskIds) => DB::table('tasks')
                ->whereIn('id', $taskIds)
                ->get(['id', ...self::LINK_COLUMNS])
                ->each(fn (object $task) => DB::table('time_entries')
                    ->where('task_id', $task->id)
                    ->update(Arr::only((array) $task, self::LINK_COLUMNS))));
    }

    public function down(): void {}

    /**
     * Null-safe "differs" for every link, portable across MySQL and SQLite.
     */
    private function anyLinkDiffers(Builder $query): void
    {
        foreach (self::LINK_COLUMNS as $column) {
            $query->orWhereColumn("time_entries.{$column}", '<>', "tasks.{$column}")
                ->orWhere(fn (Builder $nested) => $nested->whereNull("time_entries.{$column}")->whereNotNull("tasks.{$column}"))
                ->orWhere(fn (Builder $nested) => $nested->whereNotNull("time_entries.{$column}")->whereNull("tasks.{$column}"));
        }
    }
};
