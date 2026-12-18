<?php

declare(strict_types=1);

namespace App\Stats\Tasks;

use App\Enums\TaskListStatus;
use App\Models\Task;
use App\Models\TaskStatus;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\Tasks\TaskVisibilityScope;
use App\Stats\AbstractStatsDefinition;
use App\Stats\Support\Aggregates;
use App\Stats\Widgets\DistributionChart;
use App\Stats\Widgets\DistributionItem;
use App\Stats\Widgets\StatFormat;
use App\Stats\Widgets\TrendChart;
use App\Stats\Widgets\Widget;
use App\Tables\Tasks\TaskTreeScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Statistics panel of the `tasks` module (spec 0147): the work-order Task
 * board's KPIs (`task-board-metrics.ts`) — overdue, due today, estimated and
 * actual minutes — then the breakdown by status and by priority and the
 * monthly creation trend.
 *
 * Counted over ROOT tasks only, like the board (D-5), and always narrowed to
 * what the actor may see (TaskVisibilityScope, D-9 of spec 0101): unlike the
 * other modules, a Task panel must never reveal counts of hidden rows.
 */
class TasksStatsDefinition extends AbstractStatsDefinition
{
    public function domain(): string
    {
        return 'tasks';
    }

    public function modelClass(): string
    {
        return Task::class;
    }

    /** Widgets are narrowed by TaskVisibilityScope, so each actor has their own numbers. */
    public function cacheScope(User $actor): string
    {
        return 'user:'.$actor->getKey();
    }

    /**
     * @return array<int, Widget>
     */
    public function widgets(): array
    {
        $roots = TaskRootAggregates::of($this->roots(), Carbon::today()->toDateString(), self::TREND_MONTHS);
        $total = $roots->total();

        return [
            $this->stat('overdue', $roots->overdue($this->openStatusIds()), icon: 'alert-triangle'),
            $this->stat('due_today', $roots->dueToday(), icon: 'calendar-clock'),
            $this->stat('estimated_minutes', $roots->estimatedMinutes(), format: StatFormat::Duration, icon: 'timer'),
            $this->stat(
                key: 'actual_minutes',
                value: (int) TimeEntry::query()->whereIn('task_id', $this->roots()->select('tasks.id'))->sum('minutes'),
                format: StatFormat::Duration,
                icon: 'clock',
            ),
            $this->distribution(
                key: 'by_status',
                items: $this->topItems($roots->countsByStatus(), 'task_statuses'),
                total: $total,
                chart: DistributionChart::Donut,
            ),
            $this->distribution(
                key: 'by_priority',
                items: $this->topItems($roots->countsByPriority(), 'task_priorities'),
                total: $total,
                chart: DistributionChart::Stacked,
            ),
            $this->trend(
                key: 'trend',
                points: Aggregates::trendPoints($roots->countsByMonth(), self::TREND_MONTHS),
                chart: TrendChart::Columns,
                tone: 2,
            ),
        ];
    }

    /**
     * The actor's visible root tasks.
     *
     * @return Builder<Task>
     */
    private function roots(): Builder
    {
        return TaskVisibilityScope::scopeToActor(TaskTreeScope::whereRoot(Task::query()), Auth::user());
    }

    /**
     * "Scaduto" counts only statuses outside a closing phase (board's `isOverdue`).
     *
     * @return array<int, int>
     */
    private function openStatusIds(): array
    {
        return TaskStatus::query()
            ->whereNotIn('group', TaskListStatus::Completed->groups())
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * The top lookups by count, labelled and coloured from their table; an id
     * with no row there is dropped, as the joined ranking did.
     *
     * @param  array<int, int>  $counts  highest first
     * @return array<int, DistributionItem>
     */
    private function topItems(array $counts, string $lookupTable): array
    {
        $top = array_slice($counts, 0, self::TOP_LIMIT, true);
        $lookups = DB::table($lookupTable)->whereIn('id', array_keys($top))->get(['id', 'name', 'color'])->keyBy('id');
        $items = [];

        foreach ($top as $id => $count) {
            $lookup = $lookups->get($id);

            if ($lookup !== null) {
                $items[] = new DistributionItem(
                    key: (string) $id,
                    label: (string) $lookup->name,
                    value: $count,
                    color: $lookup->color === null ? null : (string) $lookup->color,
                );
            }
        }

        return $items;
    }
}
