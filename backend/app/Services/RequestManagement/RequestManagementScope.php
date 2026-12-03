<?php

declare(strict_types=1);

namespace App\Services\RequestManagement;

use App\Enums\CategoryUsageArea;
use App\Models\Quote;
use App\Models\User;
use App\RequestManagement\RequestModule;
use App\Services\Assignment\ActorCompetenceReach;
use App\Services\Assignment\CompetenceReach;
use App\Services\Opportunities\OpportunityVisibilityScope;
use App\Services\OrgChart\ActorSubordinates;
use App\Services\ProductCategories\UsageAreaRowFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * THE single implementation of the "solo le mie righe" rule (spec 0086,
 * scope §in "Scoping non-supervisore riscritto... in tutti e 6 i punti").
 * Bypass and predicate are identical for every caller — endpoint guard, query
 * builder, or in-memory filter — the three shapes below are the SAME rule
 * expressed for each shape, so none of them can drift from one another again.
 *
 * Spec 0105 turned the rule from binary into three tiers, evaluated in this
 * order:
 *  1. `request-management.viewAll` — sees every offer, nothing else evaluated.
 *  2. the actor is on that offer's team (spec 0373): its GA2 "Operatore"
 *     (`quotes.operator_id`, spec 0087 D-9), its Supervisore
 *     (`quotes.supervisor_id`) or a Gestore account of any position
 *     (`quote_user`).
 *  3. `request-management.viewSite` (D-1) — the offer's Sede operativa
 *     (`quotes.operational_site_id`) is one of the actor's own memberships,
 *     physical or remote alike (spec 0103 D-1, D-4 here).
 * Spec 0165 adds, for Gestione Iscritti only, tier 3-bis:
 *  3b. `enrollee-management.viewPrimarySite` — the offer's Sede is the actor's
 *      PHYSICAL one; remote memberships do not count (D-2).
 * Tiers 3 and 3b resolve to ONE list of Sede ids (visibleSiteIds()), so the
 * record, query and mention shapes cannot drift from each other.
 * Tiers 2 and 3 are a UNION, never a replacement (D-6): holding `viewSite`
 * never costs an actor the requests they operate in someone else's Sede — the
 * state spec 0079's "Trasferisci contatto" routinely produces.
 *
 * The tier-3 grant is a ROW gate, not an action grant: it widens WHICH offers
 * are in scope, never WHAT may be done to them (D-2). Every write keeps
 * asking for its own ability (`update`, `delete`, `assignOperator`,
 * `transferContact`, `assignManagerGa1`) on top.
 *
 * FAIL-CLOSED (constraints, non-negotiable): a null actor never widens
 * visibility. `scopeToActor()` degrades a null/non-viewAll actor to an
 * always-empty result, never to "sees everything". An offer with NO Sede
 * (`operational_site_id` NULL) belongs to no site and is therefore out of
 * tier 3 for everyone (D-3) — `whereIn` never matches NULL, and the record
 * shape asserts it explicitly.
 *
 * Spec 0340 adds tier 4, `{module}.viewCompetence`: the offer's opportunity
 * carries a product line in a category of the actor's assignment competence
 * (every offer when the competence covers all categories), on every Sede (D-1).
 * UNION with tiers 2, 3 and 3b, a ROW gate that grants no action (D-5); an
 * actor with no competence gets exactly what they got without the ability.
 *
 * Spec 0446 adds tier 5, `{module}.viewTeam`: one of the actor's sottoposti in
 * the org chart (ActorSubordinates) is on the offer's team, as tier 2 reads it.
 * UNION with the others, a ROW gate as well.
 *
 * Spec 0130: parameterized by `RequestModule` so "Gestione Iscritti" reuses
 * every shape UNCHANGED rather than forking them — the permission prefix
 * (`$module->permission(...)`) AND the row-state filter
 * (`$module->statusGroups()`, D-2) both come off the module. Every method
 * defaults to `RequestModule::Requests`, so the refactor is at parity: no
 * existing call-site's behaviour changes by omitting the new parameter.
 * The state filter is evaluated INDEPENDENTLY of the viewAll/operator/site
 * tiers below (D-2 is orthogonal to D-5) — a viewAll Iscritti actor still
 * sees only `validated`/`closed_won` rows.
 */
final class RequestManagementScope
{
    /**
     * @throws HttpException 403 when $quote's status is out of $module's
     *                       filter, or $user is neither on $quote's team nor
     *                       a member of its Sede under the viewSite grant,
     *                       nor holds the viewAll ability
     */
    public function assertInScope(User $user, Quote $quote, RequestModule $module = RequestModule::Requests): void
    {
        // Spec 0389 rev.2: a request whose categories are all reserved to
        // Opportunita' is not part of this section, like an out-of-state one.
        if (! self::isInStatusScope($quote, $module) || ! UsageAreaRowFilter::allows($quote->loadMissing('opportunity')->opportunity, CategoryUsageArea::Requests)) {
            abort(403, __('This request is outside the scope of this section.'));
        }

        if ($user->can($module->permission('viewAll'))) {
            return;
        }

        if (self::isOnTeamOf($user, $quote)) {
            return;
        }

        if (self::isInActorSites($user, $quote, $module)) {
            return;
        }

        if (self::isInActorCompetence($user, $quote, $module)) {
            return;
        }

        if (self::isOnSubordinatesTeamOf($user, $quote, $module)) {
            return;
        }

        abort(403, __('You cannot see this request: neither you nor your team are on it, you are not a member of its site, and it is outside your assignment scope.'));
    }

    /**
     * Whether $user is on $quote's team (spec 0373), the record shape of the
     * team branch of scopeToActor(). Static for the per-row note affordances,
     * which have `managers` eager-loaded, so the loadMissing costs no query there.
     */
    public static function isOnTeamOf(User $user, Quote $quote): bool
    {
        return $quote->operator_id === $user->id
            || $quote->supervisor_id === $user->id
            || $quote->loadMissing('managers')->managers->contains('id', $user->id);
    }

    /**
     * The tier-5 predicate (spec 0446): one of the actor's sottoposti is on
     * $quote's team (isOnTeamOf()'s three columns). The per-row note
     * affordances have `managers` eager-loaded, so it costs no query there.
     */
    public static function isOnSubordinatesTeamOf(User $user, Quote $quote, RequestModule $module = RequestModule::Requests): bool
    {
        $subordinateIds = self::subordinateIdsOf($user, $module);

        return $subordinateIds !== [] && array_intersect($subordinateIds, [
            $quote->operator_id,
            $quote->supervisor_id,
            ...$quote->loadMissing('managers')->managers->modelKeys(),
        ]) !== [];
    }

    /**
     * The actor's sottoposti when they hold the module's `viewTeam`, none
     * otherwise (spec 0446): an empty list drops tier 5.
     *
     * @return list<int>
     */
    private static function subordinateIdsOf(User $user, RequestModule $module): array
    {
        return $user->can($module->permission('viewTeam')) ? ActorSubordinates::idsOf($user) : [];
    }

    /**
     * The tier-3/3b predicate (spec 0105, spec 0165): $quote's Sede operativa
     * is one of visibleSiteIds(). An offer with no Sede is out for everyone
     * (D-3) — asserted here rather than left to the `in_array` so the intent
     * survives a refactor of the id list.
     *
     * Static like scopeToActor() and for the same reason (D-7): the per-row
     * note affordances of QuotesTableDefinition/OpportunitiesTableDefinition
     * evaluate it with no DI wiring and no instance to hand.
     */
    public static function isInActorSites(User $user, Quote $quote, RequestModule $module = RequestModule::Requests): bool
    {
        if ($quote->operational_site_id === null) {
            return false;
        }

        return in_array($quote->operational_site_id, self::visibleSiteIds($user, $module), true);
    }

    /**
     * The tier-4 predicate (spec 0340, D-2/D-3/D-7): $quote's opportunity has a
     * product line in the actor's competence reach, or the reach covers all
     * categories. Reads the loaded `opportunity.productLines` (the grid
     * eager-loads them, so no query per row, AC-016) and loads them once
     * otherwise. MT-7 callers (note affordances) reuse this verdict.
     */
    public static function isInActorCompetence(User $user, Quote $quote, RequestModule $module = RequestModule::Requests): bool
    {
        $reach = self::competenceReachOf($user, $module);

        if ($reach->isEmpty() || $reach->all) {
            return $reach->all;
        }

        $lines = $quote->loadMissing('opportunity.productLines')->opportunity?->productLines;

        return $lines !== null && $reach->reaches($lines->pluck('product_category_id')->all());
    }

    /**
     * The actor's competence reach when they hold the module's
     * `viewCompetence`, none otherwise (spec 0340).
     */
    private static function competenceReachOf(User $user, RequestModule $module): CompetenceReach
    {
        return $user->can($module->permission('viewCompetence'))
            ? ActorCompetenceReach::for($user)
            : CompetenceReach::none();
    }

    /**
     * The Sede ids the site tiers open to $user: every membership with
     * `viewSite` (spec 0105), else the PHYSICAL one alone with
     * `viewPrimarySite` on a module that has it (spec 0165 D-2), else none.
     * `viewSite` already covers the physical Sede, so it wins outright.
     *
     * @return array<int, int>
     */
    public static function visibleSiteIds(User $user, RequestModule $module = RequestModule::Requests): array
    {
        if ($user->can($module->permission('viewSite'))) {
            return self::actorSiteIds($user);
        }

        if (! $module->hasPrimarySiteTier() || ! $user->can($module->permission(RequestModule::PRIMARY_SITE_ABILITY))) {
            return [];
        }

        $primaryId = $user->loadMissing('employment.operationalSites')->employment?->primary_operational_site_id;

        return $primaryId === null ? [] : [$primaryId];
    }

    /**
     * The D-2 row-state predicate, isolated like isOperatorOf()/
     * isInActorSites() above so it can be asserted directly on an
     * already-loaded Quote — the in-memory counterpart of the `whereIn`
     * scopeToActor() applies to a query. `Requests` (no filter, D-2) always
     * answers true; `Enrollees` checks `quoteWorkflowStatus.group` against
     * `$module->statusGroups()`, loaded on demand (Model::preventLazyLoading()
     * is active outside production, backend.md §3).
     */
    public static function isInStatusScope(Quote $quote, RequestModule $module = RequestModule::Requests): bool
    {
        $groups = $module->statusGroups();

        if ($groups === null) {
            return true;
        }

        $group = $quote->loadMissing('quoteWorkflowStatus')->quoteWorkflowStatus?->group;

        return $group !== null && in_array($group, $groups, true);
    }

    /**
     * Every Sede operativa $user belongs to — PHYSICAL and REMOTE alike
     * (spec 0103 D-1, restated as D-4 of spec 0105): the pivot
     * `employment_profile_operational_site`, read through the relation rather
     * than through the two `primary`/`remote` accessors, which would answer
     * half the question each.
     *
     * `loadMissing('employment.operationalSites')` — the authenticated actor
     * arrives with no relations loaded and Model::preventLazyLoading() is
     * active outside production (backend.md §3); the precedent is
     * RequestCreationService::actorOperationalSiteId(). Being a loadMissing,
     * the per-row callers pay for it once per request, not once per row.
     *
     * @return array<int, int>
     */
    public static function actorSiteIds(User $user): array
    {
        return $user->loadMissing('employment.operationalSites')
            ->employment?->operationalSites->pluck('id')->all() ?? [];
    }

    /**
     * Applies the SAME rule to a query builder rooted on (or joined to)
     * `quotes`: unrestricted for a viewAll actor, otherwise the union of
     * "I am on the team" and "the Sede is mine" (spec 0105, D-6). A null
     * $user — fail-closed — is scoped to a condition that can never match a
     * row, never left unrestricted.
     *
     * The disjunction is wrapped in its own `where()` closure and never hung
     * off the builder's root with a bare `orWhere` (D-6): callers hand this
     * method a query that already carries their own conditions (grid filters,
     * `opportunity_id`, the category tab scope), and a root-level OR would
     * escape every one of them — widening visibility instead of narrowing it.
     *
     * Static and stateless on purpose: TableDefinition::baseQuery() and any
     * query-rooted caller (e.g. the category tab counts once they join
     * `quotes`) can call it inline with `Auth::user()`, with no DI wiring.
     *
     * The D-2 row-state filter (`$module->statusGroups()`) is applied FIRST
     * and unconditionally — a subquery on `quote_workflow_statuses.group`,
     * so it composes with any pre-existing join/select instead of requiring
     * one. It narrows the result independently of the viewAll/operator/site
     * tiers below: a viewAll Iscritti actor still sees only
     * `validated`/`closed_won` rows.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function scopeToActor(Builder $query, ?User $user, RequestModule $module = RequestModule::Requests): Builder
    {
        self::applyStatusFilter($query, $module);
        // Spec 0389 rev.2: same for every actor, like the state filter above.
        UsageAreaRowFilter::apply($query, 'quotes.opportunity_id', CategoryUsageArea::Requests);

        if ($user?->can($module->permission('viewAll'))) {
            return $query;
        }

        if ($user === null) {
            return $query->whereNull('quotes.id');
        }

        $siteIds = self::visibleSiteIds($user, $module);
        $reach = self::competenceReachOf($user, $module);

        // Tier 4 with the all-categories flag opens every offer (D-3); the
        // status filter above has already narrowed the module's rows (AC-010).
        if ($reach->all) {
            return $query;
        }

        $subordinateIds = self::subordinateIdsOf($user, $module);

        return $query->where(function (Builder $scoped) use ($user, $siteIds, $reach, $subordinateIds): void {
            self::whereOnTeam($scoped, [$user->id]);

            if ($subordinateIds !== []) {
                $scoped->orWhere(fn (Builder $bySubordinates) => self::whereOnTeam($bySubordinates, $subordinateIds));
            }

            if ($siteIds !== []) {
                $scoped->orWhereIn('quotes.operational_site_id', $siteIds);
            }

            if (! $reach->isEmpty()) {
                $scoped->orWhereIn('quotes.opportunity_id', OpportunityVisibilityScope::competenceOpportunityIds($reach));
            }
        });
    }

    /**
     * Tier 2's predicate for any set of users: one of $userIds is the offer's
     * Operatore, Supervisore or a Gestore account (spec 0373). Shared by the
     * actor's own tier and the sottoposti one (spec 0446).
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<int, int>  $userIds
     */
    private static function whereOnTeam(Builder $query, array $userIds): void
    {
        $query->whereIn('quotes.operator_id', $userIds)
            ->orWhereIn('quotes.supervisor_id', $userIds)
            ->orWhereIn('quotes.id', static fn (QueryBuilder $team) => $team
                ->select('quote_id')
                ->from('quote_user')
                ->whereIn('user_id', $userIds));
    }

    /**
     * Whether the actor reaches the opportunity through this module: they hold
     * the module's `view` AND either `viewAll` (short-circuits BEFORE the
     * existence check, so an opportunity with zero offers stays reachable) or
     * at least one of its offers is in their scope. The one rule shared by the
     * notes descriptor and the opportunity documents access.
     */
    public static function reachesOpportunity(User $user, int $opportunityId, RequestModule $module = RequestModule::Requests): bool
    {
        if (! $user->can($module->permission('view'))) {
            return false;
        }

        if ($user->can($module->permission('viewAll'))) {
            return true;
        }

        return self::scopeToActor(Quote::query()->where('opportunity_id', $opportunityId), $user, $module)->exists();
    }

    /**
     * Cache-key identity of the rows $user can see (spec 0178 D-5): the module
     * plus `all` for a viewAll actor, otherwise the actor id and the ordered
     * visible Sede ids. Two actors with the same fingerprint see exactly the
     * same rows, so they may share an aggregate; a null actor gets `none`,
     * which never equals a real actor's fingerprint.
     *
     * It MUST change together with scopeToActor(): both encode the same
     * tiers (viewAll / team / visibleSiteIds() / competence reach / sottoposti) and a drift would let a
     * cached aggregate leak rows across scopes.
     */
    public static function scopeFingerprint(?User $user, RequestModule $module): string
    {
        if ($user === null) {
            return "{$module->value}:none";
        }

        if ($user->can($module->permission('viewAll'))) {
            return "{$module->value}:all";
        }

        $siteIds = self::visibleSiteIds($user, $module);
        sort($siteIds);

        // Hashed: the fingerprint ends up in a cache key capped at 255 chars,
        // and an actor may belong to any number of Sedi.
        $fingerprint = "{$module->value}:op:{$user->id}:sites:".($siteIds === [] ? '' : sha1(implode(',', $siteIds)));

        // Spec 0340: appended only for a viewCompetence holder, so every other
        // actor keeps the exact fingerprint (and cache entries) they had.
        if ($user->can($module->permission('viewCompetence'))) {
            $fingerprint .= ':comp:'.ActorCompetenceReach::for($user)->fingerprint();
        }

        // Spec 0446: likewise only for a viewTeam holder, keyed on the
        // sottoposti so an org chart change never serves a stale aggregate.
        $subordinateIds = self::subordinateIdsOf($user, $module);

        if ($subordinateIds !== []) {
            sort($subordinateIds);
            $fingerprint .= ':team:'.sha1(implode(',', $subordinateIds));
        }

        return $fingerprint;
    }

    /**
     * The query-builder shape of isInStatusScope(): a subquery rather than a
     * join, so it never collides with a caller's own join/alias on
     * `quote_workflow_statuses` and composes with any pre-existing condition
     * on the builder (mirrors scopeToActor()'s own reasoning for its
     * disjunction closure above).
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     */
    private static function applyStatusFilter(Builder $query, RequestModule $module): void
    {
        $groups = $module->statusGroups();

        if ($groups === null) {
            return;
        }

        $query->whereIn('quotes.quote_workflow_status_id', function ($subQuery) use ($groups): void {
            $subQuery->select('id')
                ->from('quote_workflow_statuses')
                ->whereIn('group', array_map(static fn ($group) => $group->value, $groups));
        });
    }
}
