<?php

declare(strict_types=1);

namespace App\Services\Tasks;

use App\Models\Task;
use App\Models\User;
use App\Services\OrgChart\ActorSubordinates;
use App\Services\RoleAssignmentGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * THE single implementation of the Task visibility-by-membership rule (spec
 * 0101, D-9): an actor sees a Task when they hold `tasks.viewAll` (or are
 * super-admin, through the Gate::before bypass) OR they are that Task's
 * CREATORE, RICHIEDENTE, ASSEGNATARIO or OSSERVATORE.
 *
 * Spec 0148 adds the middle tier `tasks.viewSite`: the actor also sees every
 * Task with at least one ASSEGNATARIO sharing one of the actor's Sedi
 * operative, physical or remote alike (the same membership set as
 * RequestManagementScope's `viewSite`, spec 0105 D-4). It is a UNION with the
 * membership tier, never a replacement, and a ROW gate only: what may be done
 * to the Task is still decided by TaskAbilityResolver's record-role matrix.
 * A Task with no assignee, or an actor with no Sede, never matches the tier.
 *
 * Spec 0214 adds the team tier (no permission since spec 0309: it derives from
 * the org chart, the base `tasks.view` stays required): the actor also sees every Task
 * with at least one ASSEGNATARIO among their sottoposti, direct or indirect
 * at any depth, deactivated users and deactivated intermediate managers
 * included (ActorSubordinates::idsOf()). Requester,
 * creator or watcher being a sottoposto is not enough. Like `viewSite` it is a
 * UNION with membership and `viewSite`, absorbed by `viewAll`, read-only.
 * The chain is resolved at most once per actor instance (memoized by
 * ActorSubordinates), as isVisibleTo() runs once per grid row.
 *
 * Spec 0379 adds the commessa tier (TaskWorkOrderTier): whoever sees a
 * Commessa sees its Tasks, even with no role on them (the migrated Tasks
 * mostly have no assignee). UNION with the others, absorbed by `viewAll`, read-only;
 * an actor seeing thousands of commesse gets it as a row predicate instead (D-10).
 *
 * Spec 0383 widens the membership tier itself: the assignee of the DIRECT
 * parent of a sub-task with no assignee of its own is a member of it
 * (TaskRecordRoles::isInheritedAssignee()), private or not.
 *
 * Spec 0154 D-2 adds `is_private`: a PRIVATE Task narrows ALL the wider tiers at
 * once — `viewAll`, `viewSite`, the team and the commessa tier see it ONLY through the membership tier,
 * never through the resource permission or the shared-Sede bypass — while
 * leaving the membership tier itself untouched (creator/requester/assignee/
 * watcher always see their own Task, private or not). The super-admin is the
 * one deliberate exception (Gate::before bypasses every ability check, which
 * is why this class cannot tell "true super-admin" from "holds `viewAll`"
 * through `->can()` alone — `hasRole()` is the real, un-bypassed signal),
 * checked FIRST and unconditionally, mirroring RoleAssignmentGuard's own
 * convention for the same role name.
 *
 * The rule NARROWS, it never widens: being an assegnatario does not grant
 * `tasks.view` — the resource permission is still required (AC-062), exactly
 * as `work-orders.viewAll` narrows WorkOrderVisibilityScope.
 *
 * Query shape and record shape are the SAME predicate expressed twice, so
 * the table's rows and the policy's per-record verdict can never disagree:
 * isVisibleTo() falls back to scopeToActor() whenever it cannot answer from
 * already-loaded relations.
 *
 * FAIL-CLOSED (non-negotiable, AC-064): a null actor is scoped to a
 * condition that can never match a row, never left unrestricted — an export
 * generated without an actor contains no rows.
 *
 * Static and stateless like WorkOrderVisibilityScope, for the same two
 * reasons: TasksTableDefinition::baseQuery() calls it inline with
 * `Auth::user()` and no DI wiring, and TaskPolicy must stay zero-argument
 * constructible — `permissions:sync` discovers policies with `new $class`.
 */
final class TaskVisibilityScope
{
    public const string VIEW_ALL_PERMISSION = 'tasks.viewAll';

    public const string VIEW_SITE_PERMISSION = 'tasks.viewSite';

    /**
     * @template TModel of Task
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function scopeToActor(Builder $query, ?User $user): Builder
    {
        if ($user?->hasRole(RoleAssignmentGuard::PRIVILEGED_ROLE)) {
            return $query;
        }

        if ($user === null) {
            return $query->whereNull('tasks.id');
        }

        $hasViewAll = $user->can(self::VIEW_ALL_PERMISSION);
        $siteIds = $hasViewAll ? [] : self::actorSiteIds($user);
        $teamIds = $hasViewAll ? [] : ActorSubordinates::idsOf($user);
        $everyWorkOrder = ! $hasViewAll && TaskWorkOrderTier::seesEveryWorkOrder($user);
        $someWorkOrders = ! $hasViewAll && ! $everyWorkOrder && TaskWorkOrderTier::applies($user);
        $wideWorkOrders = $someWorkOrders && TaskWorkOrderTier::isWide($user);

        return $query->where(function (Builder $scoped) use ($user, $siteIds, $teamIds, $hasViewAll, $everyWorkOrder, $someWorkOrders, $wideWorkOrders): void {
            // D-2 (spec 0154): the wider tiers see a PRIVATE Task ONLY through
            // membership — never through `viewAll`, the shared-Sede bypass,
            // the team nor the commessa tier (the id sets filter it too).
            // A wide tier goes FIRST: MySQL checks an OR left to right (spec 0379 D-10).
            if ($hasViewAll) {
                $scoped->where('tasks.is_private', false);
            } elseif ($everyWorkOrder) {
                $scoped->where(fn (Builder $wide) => $wide->where('tasks.is_private', false)->whereNotNull('tasks.work_order_id'));
            } elseif ($wideWorkOrders) {
                $scoped->where(fn (Builder $wide) => TaskWorkOrderTier::whereReachable($wide, $user));
            }

            $scoped->orWhereIn('tasks.id', self::visibleTaskIds($user, $someWorkOrders && ! $wideWorkOrders, $siteIds, $teamIds));
        });
    }

    /**
     * The same rule for one record. The two scalar branches answer without
     * any database access at all; the in-memory branches are what keep the
     * table affordable, since TasksTableDefinition asks the Gate once per
     * row and both membership relations (plus the assignees' Sedi) are
     * eager-loaded there.
     */
    public static function isVisibleTo(User $user, Task $task): bool
    {
        if ($user->hasRole(RoleAssignmentGuard::PRIVILEGED_ROLE)) {
            return true;
        }

        if ($task->creator_id === $user->id || $task->requester_id === $user->id) {
            return true;
        }

        if ($task->relationLoaded('assignees') && $task->relationLoaded('watchers')) {
            if ($task->assignees->contains('id', $user->id) || $task->watchers->contains('id', $user->id)
                || TaskRecordRoles::isInheritedAssignee($user, $task)) {
                return true;
            }

            // D-2 (spec 0154): neither wider tier below ever reaches a
            // PRIVATE Task once membership above has already failed.
            if ($task->is_private) {
                return false;
            }

            if ($user->can(self::VIEW_ALL_PERMISSION) || TaskWorkOrderTier::reaches($user, $task)) {
                return true;
            }

            if (self::hasTeamAssigneeInMemory($user, $task)) {
                return true;
            }

            $sharesSite = self::sharesSiteInMemory($user, $task);

            if ($sharesSite !== null) {
                return $sharesSite;
            }
        }

        return self::scopeToActor(Task::query()->whereKey($task->getKey()), $user)->exists();
    }

    /**
     * The ids of the Tasks $user sees through membership and the narrow wider
     * tiers (commessa list, Sede, team). A UNION starting from the per-user
     * indexes, because the equivalent OR of columns and EXISTS cannot use them:
     * it read the whole `tasks` table and ran the Sede and team EXISTS once
     * per row, which made the statistics panel and the column filters take
     * seconds in production. The derived table is what lets the optimizer
     * drive the outer query from these ids (spec 0379 D-7 for the commessa tier).
     *
     * @param  array<int, int>  $siteIds
     * @param  array<int, int>  $teamIds
     */
    private static function visibleTaskIds(User $user, bool $withWorkOrderTasks, array $siteIds, array $teamIds): QueryBuilder
    {
        $visible = DB::table('tasks')->select('id')->where('creator_id', $user->id)
            ->union(DB::table('tasks')->select('id')->where('requester_id', $user->id))
            ->union(DB::table('task_assignee')->select('task_id')->where('user_id', $user->id))
            ->union(DB::table('task_watcher')->select('task_id')->where('user_id', $user->id))
            ->union(TaskRecordRoles::inheritedAssigneeTaskIds($user));

        if ($withWorkOrderTasks) {
            $visible->union(TaskWorkOrderTier::visibleTaskIds($user));
        }

        if ($siteIds !== []) {
            $visible->union(self::siteTierTaskIds($siteIds));
        }

        if ($teamIds !== []) {
            $visible->union(self::publicTasksAssignedTo($teamIds));
        }

        return DB::query()->fromSub($visible, 'visible_tasks')->select('id');
    }

    /**
     * The `viewSite` tier as an id set: the non private Tasks with an
     * assignee whose employment holds one of $siteIds, physical or remote
     * (the same path as `assignees.employment.operationalSites`).
     *
     * @param  array<int, int>  $siteIds
     */
    private static function siteTierTaskIds(array $siteIds): QueryBuilder
    {
        return DB::table('task_assignee')
            ->join('tasks', 'tasks.id', '=', 'task_assignee.task_id')
            ->join('employment_profiles', 'employment_profiles.user_id', '=', 'task_assignee.user_id')
            ->join('employment_profile_operational_site', 'employment_profile_operational_site.employment_profile_id', '=', 'employment_profiles.id')
            ->where('tasks.is_private', false)
            ->whereIn('employment_profile_operational_site.operational_site_id', $siteIds)
            ->select('task_assignee.task_id');
    }

    /**
     * The team tier as an id set: the non private Tasks assigned to one of $userIds.
     *
     * @param  array<int, int>  $userIds
     */
    private static function publicTasksAssignedTo(array $userIds): QueryBuilder
    {
        return DB::table('task_assignee')
            ->join('tasks', 'tasks.id', '=', 'task_assignee.task_id')
            ->where('tasks.is_private', false)
            ->whereIn('task_assignee.user_id', $userIds)
            ->select('task_assignee.task_id');
    }

    /**
     * The actor's Sedi for the `viewSite` tier: empty without the permission,
     * so the tier simply drops out of the predicate. Physical and remote
     * alike, through the pivot relation (spec 0103 D-1). `loadMissing`
     * because the authenticated actor arrives with no relations loaded and
     * lazy loading is forbidden outside production (backend.md §3); the
     * per-row callers pay for it once per request.
     *
     * @return array<int, int>
     */
    private static function actorSiteIds(User $user): array
    {
        if (! $user->can(self::VIEW_SITE_PERMISSION)) {
            return [];
        }

        return $user->loadMissing('employment.operationalSites')
            ->employment?->operationalSites->pluck('id')->all() ?? [];
    }

    private static function hasTeamAssigneeInMemory(User $user, Task $task): bool
    {
        $teamIds = ActorSubordinates::idsOf($user);

        return $teamIds !== [] && array_intersect($teamIds, $task->assignees->modelKeys()) !== [];
    }

    /**
     * The `viewSite` tier answered from `assignees.employment.operationalSites`
     * when every level is already loaded, null when it is not (the caller
     * then falls back to the query shape, never guesses).
     */
    private static function sharesSiteInMemory(User $user, Task $task): ?bool
    {
        $siteIds = self::actorSiteIds($user);

        if ($siteIds === []) {
            return false;
        }

        $assigneeSiteIds = [];

        foreach ($task->assignees as $assignee) {
            if (! $assignee->relationLoaded('employment')) {
                return null;
            }

            $employment = $assignee->employment;

            if ($employment === null) {
                continue;
            }

            if (! $employment->relationLoaded('operationalSites')) {
                return null;
            }

            array_push($assigneeSiteIds, ...$employment->operationalSites->pluck('id')->all());
        }

        return array_intersect($siteIds, $assigneeSiteIds) !== [];
    }
}
