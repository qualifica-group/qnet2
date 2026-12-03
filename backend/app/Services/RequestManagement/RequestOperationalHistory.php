<?php

declare(strict_types=1);

namespace App\Services\RequestManagement;

use App\Models\Opportunity;
use App\Models\User;

/**
 * The module's operational history entry (spec 0049 D-9): anchored on the
 * OPPORTUNITY, which the Quote's own model log never reaches. Shared by the
 * work panel and by the team enlistment of a note mention (spec 0441 D-4),
 * so both write the same entry the history tab already renders.
 */
final class RequestOperationalHistory
{
    private const string DESCRIPTION = 'Request management work update';

    /**
     * @param  array<string, mixed>  $changed
     * @param  array<string, mixed>  $old
     */
    public static function record(Opportunity $opportunity, User $actor, array $changed, array $old): void
    {
        if ($changed === []) {
            return;
        }

        activity($opportunity->getTable())
            ->performedOn($opportunity)
            ->causedBy($actor)
            ->event('updated')
            ->withProperties(['attributes' => $changed, 'old' => $old])
            ->log(self::DESCRIPTION);
    }
}
