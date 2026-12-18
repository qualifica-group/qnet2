<?php

declare(strict_types=1);

namespace App\Services\WorkOrders;

use App\Enums\WorkOrderType;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Assignment\ActorCompetenceReach;
use App\Services\Assignment\CompetenceReach;
use App\Services\Assignment\CompetenceVerdictProjector;
use App\Services\OrgChart\ActorSubordinates;
use App\Services\RequestManagement\RequestManagementScope;
use App\Tables\CategoryTabs\WorkOrderSourceQuotes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * THE single implementation of the "solo le mie commesse" rule (user
 * directive 2026-09-02): an actor sees a Commessa when they hold
 * `work-orders.viewAll` (or are super-admin, through the Gate::before
 * bypass) OR they are one of that commessa's Responsabili (`supervisors`)
 * or Partecipanti (`participants`) OR (spec 0316) they hold
 * `work-orders.viewSite` and one of its source offers (`quote_id`, or the
 * offers of its pivot lines) sits in one of the actor's operational sites OR
 * (spec 0340) they hold `work-orders.viewCompetence` and a source offer carries
 * a REVENUE line on a category their assignment competence reaches (every
 * commessa when the competence is the "all categories" wildcard) OR (spec
 * 0446) they hold `work-orders.viewTeam` and a Responsabile or Partecipante
 * is one of their sottoposti in the org chart (ActorSubordinates).
 *
 * A PROJECT commessa ignores those Commesse tiers (user decision 2026-12-09):
 * the actor sees it when they are one of its Responsabili or Partecipanti, or
 * hold `project-work-orders.viewAll` (WorkOrderTypeAccess).
 *
 * The rule NARROWS, it never widens: being a Responsabile does not grant
 * `work-orders.view` — the resource permission is still required, exactly as
 * `request-management.viewAll` narrows RequestManagementScope.
 *
 * Query shape and record shape are the SAME predicate expressed twice, so
 * the table's rows and the policy's per-record verdict can never disagree:
 * isVisibleTo() falls back to scopeToActor() whenever it cannot answer from
 * already-loaded relations.
 *
 * FAIL-CLOSED (non-negotiable): a null actor is scoped to a condition that
 * can never match a row, never left unrestricted.
 *
 * Static and stateless like RequestManagementScope::scopeToActor(), for the
 * same two reasons: TableDefinition::baseQuery() calls it inline with
 * `Auth::user()` and no DI wiring, and WorkOrderPolicy must stay
 * zero-argument constructible — `permissions:sync` discovers policies with
 * `new $class`.
 */
final class WorkOrderVisibilityScope
{
    public const VIEW_ALL_PERMISSION = 'work-orders.viewAll';

    public const VIEW_SITE_PERMISSION = 'work-orders.viewSite';

    public const VIEW_COMPETENCE_PERMISSION = 'work-orders.viewCompetence';

    public const VIEW_TEAM_PERMISSION = 'work-orders.viewTeam';

    /** Row attribute projected by withCompetenceVerdict(): the competence tier's verdict for the row. */
    public const COMPETENCE_VERDICT_ATTRIBUTE = 'competence_scoped';

    /**
     * The list shape: the competence tier as a set of ids, materialized once
     * per query (a correlated check would run on every scanned commessa).
     *
     * @template TModel of WorkOrder
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function scopeToActor(Builder $query, ?User $user): Builder
    {
        return self::scoped($query, $user, false);
    }

    /**
     * @template TModel of WorkOrder
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private static function scoped(Builder $query, ?User $user, bool $singleRecord): Builder
    {
        if ($user === null) {
            return $query->whereNull('work_orders.id');
        }

        $everyProject = $user->can(self::projectViewAllPermission());

        if ($everyProject && $user->can(self::VIEW_ALL_PERMISSION)) {
            return $query;
        }

        return $query->where(function (Builder $scoped) use ($user, $everyProject, $singleRecord): void {
            self::whereMember($scoped, $user);
            self::orWhereProcessingTiers($scoped, $user, $singleRecord);

            if ($everyProject) {
                $scoped->orWhere('work_orders.type', WorkOrderType::Project->value);
            }
        });
    }

    /**
     * The Commesse tiers beyond membership (viewAll, team, site, competence),
     * on the processing commesse only. Adds nothing when the actor holds none.
     *
     * @template TModel of WorkOrder
     *
     * @param  Builder<TModel>  $scoped
     */
    private static function orWhereProcessingTiers(Builder $scoped, User $user, bool $singleRecord): void
    {
        $processing = fn (Builder $query): Builder => $query->where('work_orders.type', '!=', WorkOrderType::Project->value);

        if ($user->can(self::VIEW_ALL_PERMISSION)) {
            $scoped->orWhere($processing);

            return;
        }

        $siteIds = self::siteIds($user);
        $reach = self::competenceReach($user);
        $subordinateIds = self::subordinateIdsOf($user);

        if ($siteIds === [] && $reach === null && $subordinateIds === []) {
            return;
        }

        $scoped->orWhere(fn (Builder $tiered): Builder => $processing($tiered)->where(function (Builder $tiers) use ($siteIds, $reach, $subordinateIds, $singleRecord): void {
            if ($subordinateIds !== []) {
                $tiers->orWhereHas('supervisors', fn (Builder $supervisors) => $supervisors->whereIn('users.id', $subordinateIds))
                    ->orWhereHas('participants', fn (Builder $participants) => $participants->whereIn('users.id', $subordinateIds));
            }

            if ($siteIds !== []) {
                $tiers->orWhere(fn (Builder $bySite) => $bySite->withSourceQuoteInSites($siteIds));
            }

            if ($reach === null) {
                return;
            }

            // A reach covers up to half the commesse: one record checks it with indexed
            // EXISTS (5 ms), a list with the set built once (WorkOrderSourceQuotes).
            match (true) {
                $reach->all => $tiers->orWhereNotNull('work_orders.id'),
                $singleRecord => $tiers->orWhere(fn (Builder $competent): Builder => WorkOrderSourceQuotes::whereRevenueCategory($competent, $reach->categoryIds)),
                default => $tiers->orWhereIn('work_orders.id', WorkOrderSourceQuotes::withRevenueCategory($reach->categoryIds)),
            };
        }));
    }

    /**
     * The commesse where the actor is Responsabile or Partecipante: the membership
     * tier of scopeToActor(), also kept by the Commesse page's default parent
     * category (WorkOrderAdvancedFilterApplier).
     *
     * @template TModel of WorkOrder
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function whereMember(Builder $query, User $user): Builder
    {
        return $query
            ->whereHas('supervisors', fn (Builder $supervisors) => $supervisors->whereKey($user->id))
            ->orWhereHas('participants', fn (Builder $participants) => $participants->whereKey($user->id));
    }

    /**
     * Whether $user is a Responsabile or Partecipante of the commessa: the
     * record-level membership whereMember() expresses as a query. Answered in
     * memory when both relations are loaded (the task board loads them once).
     */
    public static function isMember(WorkOrder|int $workOrder, User $user): bool
    {
        if ($workOrder instanceof WorkOrder && $workOrder->relationLoaded('supervisors') && $workOrder->relationLoaded('participants')) {
            return $workOrder->supervisors->contains('id', $user->id) || $workOrder->participants->contains('id', $user->id);
        }

        $workOrderId = $workOrder instanceof WorkOrder ? (int) $workOrder->getKey() : $workOrder;

        return DB::table('work_order_supervisor')->where('work_order_id', $workOrderId)->where('user_id', $user->id)->exists()
            || DB::table('work_order_participant')->where('work_order_id', $workOrderId)->where('user_id', $user->id)->exists();
    }

    /**
     * Whether scopeToActor() leaves the actor every commessa: every project one
     * (`project-work-orders.viewAll`) and every processing one (`viewAll`, or the
     * "all categories" competence). Lets a caller skip the subquery (spec 0379 D-7).
     */
    public static function seesEveryWorkOrder(User $user): bool
    {
        return $user->can(self::projectViewAllPermission())
            && ($user->can(self::VIEW_ALL_PERMISSION) || self::competenceReach($user)?->all === true);
    }

    /**
     * Projects the competence tier's verdict on each row (spec 0340, AC-016),
     * so isVisibleTo() answers a competence-only row from the attribute instead
     * of one query per row. Built from the SAME rule as scopeToActor()
     * (WorkOrderSourceQuotes), as indexed EXISTS run once on the loaded ids
     * (CompetenceVerdictProjector), never per scanned row.
     * No-op when the actor has no competence tier or it covers everything, and
     * for `work-orders.viewAll`: isVisibleTo() answers before reading the verdict.
     *
     * @template TModel of WorkOrder
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function withCompetenceVerdict(Builder $query, ?User $user): Builder
    {
        if ($user === null || $user->can(self::VIEW_ALL_PERMISSION)) {
            return $query;
        }

        $reach = self::competenceReach($user);

        if ($reach === null || $reach->all) {
            return $query;
        }

        return CompetenceVerdictProjector::attach(
            $query,
            self::COMPETENCE_VERDICT_ATTRIBUTE,
            static fn (QueryBuilder $rows): QueryBuilder => WorkOrderSourceQuotes::whereRevenueCategory($rows, $reach->categoryIds),
        );
    }

    /**
     * The same rule for one record. The in-memory branch is what keeps the
     * table affordable: WorkOrdersTableDefinition asks the Gate three times
     * per row, and both membership relations are eager-loaded there, so no
     * branch of that loop hits the database.
     */
    public static function isVisibleTo(User $user, WorkOrder $workOrder): bool
    {
        if ($workOrder->type === WorkOrderType::Project) {
            return $user->can(self::projectViewAllPermission()) || self::isMember($workOrder, $user);
        }

        if ($user->can(self::VIEW_ALL_PERMISSION)) {
            return true;
        }

        if ($workOrder->relationLoaded('supervisors') && $workOrder->relationLoaded('participants')) {
            if ($workOrder->supervisors->contains('id', $user->id) || $workOrder->participants->contains('id', $user->id)) {
                return true;
            }

            $subordinateIds = self::subordinateIdsOf($user);

            if ($subordinateIds !== [] && array_intersect($subordinateIds, [...$workOrder->supervisors->modelKeys(), ...$workOrder->participants->modelKeys()]) !== []) {
                return true;
            }

            $inMemory = self::tiersInMemory($user, $workOrder);

            if ($inMemory !== null) {
                return $inMemory;
            }
        }

        return self::scoped(WorkOrder::query()->whereKey($workOrder->getKey()), $user, true)->exists();
    }

    /**
     * Site / competence verdict from loaded data only; null when a needed
     * relation or projected verdict is missing, so the caller falls back to
     * the query shape.
     */
    private static function tiersInMemory(User $user, WorkOrder $workOrder): ?bool
    {
        $siteIds = self::siteIds($user);

        if ($siteIds !== []) {
            $bySite = self::isInSitesInMemory($workOrder, $siteIds);

            if ($bySite === null) {
                return null;
            }

            if ($bySite) {
                return true;
            }
        }

        $reach = self::competenceReach($user);

        if ($reach === null) {
            return false;
        }

        if ($reach->all) {
            return true;
        }

        return array_key_exists(self::COMPETENCE_VERDICT_ATTRIBUTE, $workOrder->getAttributes())
            ? $workOrder->getAttribute(self::COMPETENCE_VERDICT_ATTRIBUTE) !== null
            : null;
    }

    private static function projectViewAllPermission(): string
    {
        return WorkOrderTypeAccess::viewAllPermission(WorkOrderType::Project);
    }

    /**
     * The actor's non-empty competence reach, or null when they lack
     * `work-orders.viewCompetence` or have no competence (the tier adds nothing).
     */
    private static function competenceReach(User $user): ?CompetenceReach
    {
        if (! $user->can(self::VIEW_COMPETENCE_PERMISSION)) {
            return null;
        }

        $reach = ActorCompetenceReach::for($user);

        return $reach->isEmpty() ? null : $reach;
    }

    /**
     * The actor's sottoposti when they hold `work-orders.viewTeam`, none
     * otherwise (spec 0446): an empty list drops the branch.
     *
     * @return list<int>
     */
    private static function subordinateIdsOf(User $user): array
    {
        return $user->can(self::VIEW_TEAM_PERMISSION) ? ActorSubordinates::idsOf($user) : [];
    }

    /**
     * The actor's sites for the site tier: empty (no site branch at all) unless
     * they hold `work-orders.viewSite`.
     *
     * @return array<int, int>
     */
    private static function siteIds(User $user): array
    {
        return $user->can(self::VIEW_SITE_PERMISSION) ? RequestManagementScope::actorSiteIds($user) : [];
    }

    /**
     * Site verdict from loaded relations only: the offer when `quote_id` is set,
     * the pivot lines' offers otherwise (what the table's baseQuery loads).
     * Null when a needed relation is not loaded, so the caller falls back to
     * the query shape.
     *
     * @param  array<int, int>  $siteIds
     */
    private static function isInSitesInMemory(WorkOrder $workOrder, array $siteIds): ?bool
    {
        // Spec 0431, D-10: a commessa born without an offer sits in its own operational site.
        if ($workOrder->is_standalone) {
            return in_array($workOrder->operational_site_id, $siteIds, true);
        }

        if ($workOrder->quote_id !== null) {
            return $workOrder->relationLoaded('quote')
                ? in_array($workOrder->quote?->operational_site_id, $siteIds, true)
                : null;
        }

        if (! $workOrder->relationLoaded('quoteLines')
            || $workOrder->quoteLines->contains(fn ($line) => ! $line->relationLoaded('quote'))) {
            return null;
        }

        return $workOrder->quoteLines->contains(
            fn ($line) => in_array($line->quote?->operational_site_id, $siteIds, true)
        );
    }
}
