<?php

declare(strict_types=1);

namespace App\Stats\Tasks;

use App\Models\Task;
use App\Stats\Support\Aggregates;
use App\Tables\Tasks\TaskAdvancedFilterApplier;
use Illuminate\Database\Eloquent\Builder;

/**
 * Every count of the Tasks statistics panel that reads the visible root tasks,
 * in ONE grouped query (status x priority x creation month). The visibility
 * predicate is the expensive part of each statement, and the panel used to
 * evaluate it once per widget: nine statements of 3-10 s each in production
 * (2026-12-09), past the 60 s PHP-FPM limit.
 */
final class TaskRootAggregates
{
    private const string STATUS = 'task_status_id';

    private const string PRIORITY = 'task_priority_id';

    private const string BUCKET = 'bucket';

    /**
     * @param  array<int, object{task_status_id: int|null, task_priority_id: int|null, bucket: string|null, aggregate: int|string, estimated: int|string|null, due_today: int|string|null, due_before: int|string|null}>  $groups
     */
    private function __construct(private readonly array $groups) {}

    /**
     * @param  Builder<Task>  $roots  the actor's visible root tasks
     */
    public static function of(Builder $roots, string $today, int $trendMonths): self
    {
        $due = TaskAdvancedFilterApplier::DUE_REFERENCE_SQL;
        $month = Aggregates::monthExpression('tasks.created_at');

        $groups = $roots->toBase()
            ->select(['tasks.'.self::STATUS, 'tasks.'.self::PRIORITY])
            ->selectRaw("CASE WHEN tasks.created_at >= ? THEN {$month} END as ".self::BUCKET, [Aggregates::trendStart($trendMonths)->toDateString()])
            ->selectRaw('COUNT(*) as aggregate')
            ->selectRaw('SUM(tasks.estimated_minutes) as estimated')
            ->selectRaw("SUM(CASE WHEN {$due} = ? THEN 1 ELSE 0 END) as due_today", [$today])
            ->selectRaw("SUM(CASE WHEN {$due} < ? THEN 1 ELSE 0 END) as due_before", [$today])
            ->groupBy(['tasks.'.self::STATUS, 'tasks.'.self::PRIORITY, self::BUCKET])
            ->get()
            ->all();

        return new self($groups);
    }

    public function total(): int
    {
        return $this->sum('aggregate');
    }

    public function dueToday(): int
    {
        return $this->sum('due_today');
    }

    public function estimatedMinutes(): int
    {
        return $this->sum('estimated');
    }

    /**
     * Due before today in one of the given (non closing) statuses.
     *
     * @param  array<int, int>  $statusIds
     */
    public function overdue(array $statusIds): int
    {
        return $this->sum('due_before', static fn (object $group): bool => in_array((int) $group->{self::STATUS}, $statusIds, true));
    }

    /** @return array<int, int> count per status id, highest first, unset statuses left out */
    public function countsByStatus(): array
    {
        return $this->countsBy(self::STATUS);
    }

    /** @return array<int, int> count per priority id, highest first, unset priorities left out */
    public function countsByPriority(): array
    {
        return $this->countsBy(self::PRIORITY);
    }

    /** @return array<string, int> count per `YYYY-MM` creation month inside the trend window */
    public function countsByMonth(): array
    {
        $counts = [];

        foreach ($this->groups as $group) {
            if ($group->{self::BUCKET} !== null) {
                $counts[$group->{self::BUCKET}] = ($counts[$group->{self::BUCKET}] ?? 0) + (int) $group->aggregate;
            }
        }

        return $counts;
    }

    /** @return array<int, int> */
    private function countsBy(string $column): array
    {
        $counts = [];

        foreach ($this->groups as $group) {
            if ($group->{$column} !== null) {
                $counts[(int) $group->{$column}] = ($counts[(int) $group->{$column}] ?? 0) + (int) $group->aggregate;
            }
        }

        arsort($counts);

        return $counts;
    }

    private function sum(string $field, ?callable $keep = null): int
    {
        $total = 0;

        foreach ($this->groups as $group) {
            if ($keep === null || $keep($group)) {
                $total += (int) $group->{$field};
            }
        }

        return $total;
    }
}
