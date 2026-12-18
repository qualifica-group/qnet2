<?php

declare(strict_types=1);

namespace App\Services\Quotes;

use App\Models\Quote;
use App\Models\User;
use App\Services\Assignment\ActorCompetenceReach;
use App\Services\Assignment\CompetenceReach;
use App\Services\Assignment\CompetenceVerdictProjector;
use App\Services\OrgChart\ActorSubordinates;
use App\Services\RequestManagement\RequestManagementScope;
use App\Tables\CategoryTabs\RevenueCategoryQuoteIds;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * THE single implementation of the Offerta record-visibility rule (spec 0316):
 * an actor sees a quote when they hold `{resource}.viewAll` (or are
 * super-admin, through Gate::before), OR the quote is theirs (Supervisore or
 * Gestore account, any position), OR they hold `{resource}.viewSite` and the
 * quote's operational site is one of theirs (physical or remote), OR (spec
 * 0340) they hold `{resource}.viewCompetence` and the quote carries a REVENUE
 * line on a category their assignment competence reaches (all quotes when the
 * competence is the "all categories" wildcard), OR (spec 0446) they hold
 * `{resource}.viewTeam` and the Supervisore or a Gestore account of the quote is
 * one of their sottoposti in the org chart (ActorSubordinates).
 *
 * Parameterized on the permission prefix so Contratti reuse the very same
 * predicate (through `whereHas('quote', ...)`) with their own permissions.
 *
 * The rule NARROWS, it never widens: the resource's `view` permission is
 * still required by the policy. FAIL-CLOSED: a null actor matches no row.
 * Static and stateless like WorkOrderVisibilityScope.
 */
final class QuoteVisibilityScope
{
    public const DEFAULT_RESOURCE = 'quotes';

    public const VIEW_SITE_ABILITY = 'viewSite';

    public const VIEW_ALL_ABILITY = 'viewAll';

    public const VIEW_COMPETENCE_ABILITY = 'viewCompetence';

    public const VIEW_TEAM_ABILITY = 'viewTeam';

    /** Row attribute projected by withCompetenceVerdict(): the competence tier's verdict for the row. */
    public const COMPETENCE_VERDICT_ATTRIBUTE = 'competence_scoped';

    /**
     * The offers where the actor is in the team (Supervisore or Gestore
     * account): the membership tier of scopeToActor(), also kept by the
     * page's default parent category (CommercialListFilterApplier).
     *
     * @template TModel of Quote
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function whereMember(Builder $query, User $user): Builder
    {
        return $query
            ->where('quotes.supervisor_id', $user->id)
            ->orWhereHas('managers', fn (Builder $managers) => $managers->whereKey($user->id));
    }

    /**
     * @template TModel of Quote
     *
     * @param  Builder<TModel>  $query  rooted on (or nested under) `quotes`
     * @return Builder<TModel>
     */
    public static function scopeToActor(Builder $query, ?User $user, string $resource = self::DEFAULT_RESOURCE): Builder
    {
        if ($user === null) {
            return $query->whereNull('quotes.id');
        }

        if ($user->can($resource.'.'.self::VIEW_ALL_ABILITY)) {
            return $query;
        }

        $siteIds = self::siteIds($user, $resource);
        $reach = self::competenceReach($user, $resource);
        $subordinateIds = self::subordinateIdsOf($user, $resource);

        // Own the disjunction in a closure so the OR cannot escape the
        // caller's filters.
        return $query->where(function (Builder $scoped) use ($user, $siteIds, $reach, $subordinateIds): void {
            self::whereMember($scoped, $user);

            if ($subordinateIds !== []) {
                $scoped->orWhereIn('quotes.supervisor_id', $subordinateIds)
                    ->orWhereHas('managers', fn (Builder $managers) => $managers->whereIn('users.id', $subordinateIds));
            }

            if ($siteIds !== []) {
                $scoped->orWhereIn('quotes.operational_site_id', $siteIds);
            }

            if ($reach !== null) {
                $reach->all
                    ? $scoped->orWhereNotNull('quotes.id')
                    : $scoped->orWhereIn('quotes.id', RevenueCategoryQuoteIds::subquery($reach->categoryIds));
            }
        });
    }

    /**
     * Projects the competence tier's verdict on each row (spec 0340, AC-016),
     * so isVisibleTo() answers a competence-only row from the attribute instead
     * of one query per row. Built from the SAME subquery as scopeToActor(), run
     * once on the loaded ids (CompetenceVerdictProjector), never per scanned row.
     * No-op when the actor has no competence tier or it covers everything, and
     * for `{resource}.viewAll`: isVisibleTo() answers before reading the verdict.
     *
     * @template TModel of Quote
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function withCompetenceVerdict(Builder $query, ?User $user, string $resource = self::DEFAULT_RESOURCE): Builder
    {
        if ($user === null || $user->can($resource.'.'.self::VIEW_ALL_ABILITY)) {
            return $query;
        }

        $reach = self::competenceReach($user, $resource);

        if ($reach === null || $reach->all) {
            return $query;
        }

        return CompetenceVerdictProjector::attach(
            $query,
            self::COMPETENCE_VERDICT_ATTRIBUTE,
            static fn (QueryBuilder $rows): QueryBuilder => $rows->whereIn('quotes.id', RevenueCategoryQuoteIds::subquery($reach->categoryIds)),
        );
    }

    /**
     * The same rule for one record, answered in memory when `managers` is
     * loaded so the table's per-row Gate checks stay query-free.
     */
    public static function isVisibleTo(User $user, Quote $quote, string $resource = self::DEFAULT_RESOURCE): bool
    {
        if ($user->can($resource.'.'.self::VIEW_ALL_ABILITY)) {
            return true;
        }

        if ($quote->relationLoaded('managers')) {
            $inMemory = self::tiersInMemory($user, $quote, $resource);

            if ($inMemory !== null) {
                return $inMemory;
            }
        }

        return self::scopeToActor(Quote::query()->whereKey($quote->getKey()), $user, $resource)->exists();
    }

    /**
     * Own / team / site / competence verdict from loaded data only; null when
     * the competence tier applies but the row carries no projected verdict.
     */
    private static function tiersInMemory(User $user, Quote $quote, string $resource): ?bool
    {
        if ($quote->supervisor_id === $user->id || $quote->managers->contains('id', $user->id)) {
            return true;
        }

        $subordinateIds = self::subordinateIdsOf($user, $resource);

        if ($subordinateIds !== [] && array_intersect($subordinateIds, [$quote->supervisor_id, ...$quote->managers->modelKeys()]) !== []) {
            return true;
        }

        if ($quote->operational_site_id !== null
            && in_array($quote->operational_site_id, self::siteIds($user, $resource), true)) {
            return true;
        }

        $reach = self::competenceReach($user, $resource);

        if ($reach === null) {
            return false;
        }

        if ($reach->all) {
            return true;
        }

        return array_key_exists(self::COMPETENCE_VERDICT_ATTRIBUTE, $quote->getAttributes())
            ? $quote->getAttribute(self::COMPETENCE_VERDICT_ATTRIBUTE) !== null
            : null;
    }

    /**
     * The actor's non-empty competence reach, or null when they lack
     * `{resource}.viewCompetence` or have no competence (the tier adds nothing).
     */
    private static function competenceReach(User $user, string $resource): ?CompetenceReach
    {
        if (! $user->can($resource.'.'.self::VIEW_COMPETENCE_ABILITY)) {
            return null;
        }

        $reach = ActorCompetenceReach::for($user);

        return $reach->isEmpty() ? null : $reach;
    }

    /**
     * The actor's sottoposti when they hold `{resource}.viewTeam`, none
     * otherwise (spec 0446): an empty list drops the branch.
     *
     * @return list<int>
     */
    private static function subordinateIdsOf(User $user, string $resource): array
    {
        return $user->can($resource.'.'.self::VIEW_TEAM_ABILITY) ? ActorSubordinates::idsOf($user) : [];
    }

    /**
     * @return array<int, int>
     */
    private static function siteIds(User $user, string $resource): array
    {
        return $user->can($resource.'.'.self::VIEW_SITE_ABILITY)
            ? RequestManagementScope::actorSiteIds($user)
            : [];
    }
}
