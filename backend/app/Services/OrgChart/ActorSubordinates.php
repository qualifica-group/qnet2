<?php

declare(strict_types=1);

namespace App\Services\OrgChart;

use App\Models\User;
use App\Services\TimeEntries\TimeEntrySubordinateResolver;
use WeakMap;

/**
 * The actor's sottoposti for the record-visibility team tiers: the Task tier
 * (specs 0214, 0309) and the `viewTeam` tier of Opportunita', Offerte,
 * Commesse, Gestione Richieste and Gestione Iscritti (spec 0446). Direct and
 * indirect at any depth, deactivated users and deactivated intermediate
 * managers included (TimeEntrySubordinateResolver::allDescendantIds()).
 *
 * Memoized per actor instance: the visibility rules ask once per grid row and
 * the chain is a projection query plus a BFS. A WeakMap (not a static array by
 * id) so the cache dies with the instance and never leaks across requests or
 * tests.
 */
final class ActorSubordinates
{
    /** @var WeakMap<User, list<int>>|null */
    private static ?WeakMap $idsByActor = null;

    /**
     * @return list<int>
     */
    public static function idsOf(User $user): array
    {
        self::$idsByActor ??= new WeakMap;

        return self::$idsByActor[$user] ??= (new TimeEntrySubordinateResolver)->allDescendantIds($user->id);
    }
}
