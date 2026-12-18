<?php

declare(strict_types=1);

namespace App\Services\Tasks;

use App\Models\Task;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\WorkOrders\WorkOrderNotable;
use App\Services\WorkOrders\WorkOrderVisibilityScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use WeakMap;

/**
 * The commessa tier of TaskVisibilityScope (spec 0379): whoever sees a
 * Commessa (WorkOrderVisibilityScope, plus `work-orders.view` because that rule
 * only narrows) also sees its NON private Tasks. Read-only like the site and
 * team tiers: what may be done to the Task stays with TaskAbilityResolver.
 *
 * Static like the scope it serves, for the same reasons (TableDefinition and
 * TaskPolicy call it with no DI wiring).
 */
final class TaskWorkOrderTier
{
    /** @var WeakMap<User, array<int, bool>>|null */
    private static ?WeakMap $verdictsByActor = null;

    /**
     * A WeakMap like $verdictsByActor: the ids die with the actor instance,
     * so they never outlive the request.
     *
     * @var WeakMap<User, array{ids: array<int, int>|null}>|null
     */
    private static ?WeakMap $workOrderIdsByActor = null;

    /** D-2: being a Responsabile without the permission to read commesse grants nothing. */
    public static function applies(User $user): bool
    {
        return $user->can(WorkOrderNotable::VIEW_PERMISSION);
    }

    /** D-7: the actor sees every commessa, so the tier is a plain predicate rather than an id list. */
    public static function seesEveryWorkOrder(User $user): bool
    {
        return self::applies($user) && WorkOrderVisibilityScope::seesEveryWorkOrder($user);
    }

    /**
     * The non private Tasks of the commesse the actor sees, shaped to join the
     * membership UNION (D-7): `tasks.work_order_id` is indexed, so the optimizer
     * still drives the outer query from these ids.
     */
    public static function visibleTaskIds(User $user): QueryBuilder
    {
        return DB::table('tasks')
            ->select('id')
            ->where('is_private', false)
            ->whereIn('work_order_id', self::visibleWorkOrderIds($user) ?? self::visibleWorkOrders($user));
    }

    /**
     * D-10: the actor sees so many commesse (from `tasks.work_order_tier_scan_threshold`,
     * or past the inline limit) that the tier reaches most of the table. Its
     * Tasks are then cheaper to check row by row (whereReachable) than to
     * gather into the id UNION and look up one by one.
     */
    public static function isWide(User $user): bool
    {
        $ids = self::visibleWorkOrderIds($user);

        return $ids === null || count($ids) >= (int) config('tasks.work_order_tier_scan_threshold');
    }

    /**
     * The tier as a predicate on the `tasks` row, for a wide actor (D-10).
     *
     * @template TModel of Task
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function whereReachable(Builder $query, User $user): Builder
    {
        return $query->where('tasks.is_private', false)
            ->whereIn('tasks.work_order_id', self::visibleWorkOrderIds($user) ?? self::visibleWorkOrders($user));
    }

    /**
     * The ids of the commesse the actor sees, resolved once per actor
     * instance: as a subquery the commessa visibility ran inside every query
     * of a grid request (count, totals, rows, each filter value list), ~40 of
     * ~75 ms each for an operator seeing 1.5k commesse (2026-11-30, production
     * copy). Null past `tasks.work_order_tier_inline_ids_limit`: the caller
     * then keeps the subquery.
     *
     * @return array<int, int>|null
     */
    private static function visibleWorkOrderIds(User $user): ?array
    {
        self::$workOrderIdsByActor ??= new WeakMap;

        return (self::$workOrderIdsByActor[$user] ??= ['ids' => self::resolveVisibleWorkOrderIds($user)])['ids'];
    }

    /** @return array<int, int>|null */
    private static function resolveVisibleWorkOrderIds(User $user): ?array
    {
        $limit = (int) config('tasks.work_order_tier_inline_ids_limit');
        $ids = self::visibleWorkOrders($user)->limit($limit + 1)->pluck('work_orders.id')->all();

        return count($ids) > $limit ? null : $ids;
    }

    /** @return Builder<WorkOrder> */
    private static function visibleWorkOrders(User $user): Builder
    {
        return WorkOrderVisibilityScope::scopeToActor(WorkOrder::query(), $user)->select('work_orders.id');
    }

    /**
     * The same rule for one record. The verdict per commessa is memoized per
     * actor instance: a grid page asks once per row and many rows share a commessa.
     */
    public static function reaches(User $user, Task $task): bool
    {
        if ($task->is_private || $task->work_order_id === null || ! self::applies($user)) {
            return false;
        }

        if (WorkOrderVisibilityScope::seesEveryWorkOrder($user)) {
            return true;
        }

        self::$verdictsByActor ??= new WeakMap;
        $verdicts = self::$verdictsByActor[$user] ?? [];
        $verdicts[$task->work_order_id] ??= WorkOrderVisibilityScope::scopeToActor(
            WorkOrder::query()->whereKey($task->work_order_id),
            $user,
        )->exists();
        self::$verdictsByActor[$user] = $verdicts;

        return $verdicts[$task->work_order_id];
    }
}
