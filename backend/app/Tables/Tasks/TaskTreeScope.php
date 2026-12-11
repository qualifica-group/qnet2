<?php

declare(strict_types=1);

namespace App\Tables\Tasks;

use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tree/hierarchical row scoping for the `tasks` domain (spec 0157, D-1):
 * root rows only ($parentId === null) or the direct children of one parent.
 * Static and stateless, split out of TasksTableDefinition purely for its
 * file-size budget (engineering.md §6) — `TasksTableDefinition::
 * applyTreeScope()` delegates here, called by `TableService::rows()` AFTER
 * every column/advanced filter and the quick search are already applied, so
 * tree mode combines with the rest of the active query (D-1: "con tutti i
 * filtri attivi") rather than replacing it.
 */
final class TaskTreeScope
{
    /**
     * Both indexes leading with `parent_task_id`: a root filter must not use either.
     */
    public const string PARENT_INDEXES = 'tasks_parent_task_id_index, tasks_parent_task_id_subtask_position_index';

    /**
     * @param  Builder<Task>  $query
     */
    public static function apply(Builder $query, ?int $parentId): void
    {
        $parentId === null
            ? self::whereRoot($query)
            : $query->where('tasks.parent_task_id', $parentId);
    }

    /**
     * Root tasks only. The roots are ~94% of `tasks`, but InnoDB caps an index
     * estimate at half the table, so MySQL read them through `parent_task_id`
     * one row at a time: 0.84 s against a 0.23 s scan (production, 2026-12-11).
     *
     * @template TModel of Task
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function whereRoot(Builder $query): Builder
    {
        return $query->ignoreIndex(self::PARENT_INDEXES)->whereNull('tasks.parent_task_id');
    }
}
