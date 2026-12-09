<?php

declare(strict_types=1);

namespace App\Listeners;

use Laravel\Sanctum\Events\TokenAuthenticated;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Refreshes a token's `last_used_at` at most once per
 * `sanctum.last_used_at_interval_seconds`, in place of Sanctum's own
 * write on every request (`sanctum.last_used_at` is off). That write was the
 * most frequent slow statement in production (2026-12-09: 2,806 updates of
 * 2.2 s average), as each page fires several requests with the same token.
 *
 * The online-users read (spec 0187) keeps working: with the 60 s heartbeat the
 * stored value lags the real activity by at most heartbeat + interval, inside
 * `system-health.online_window_minutes`.
 */
final class TouchTokenLastUsedAt
{
    public function handle(TokenAuthenticated $event): void
    {
        $token = $event->token;

        if (! $this->isStale($token)) {
            return;
        }

        // Same write as Sanctum's Guard, which also keeps the connection's
        // "modified records" flag so a token touch never pins reads to the writer.
        $connection = $token->getConnection();
        $hadModifiedRecords = $connection->hasModifiedRecords();

        $token->forceFill(['last_used_at' => now()])->save();

        $connection->setRecordModificationState($hadModifiedRecords);
    }

    private function isStale(PersonalAccessToken $token): bool
    {
        $interval = (int) config('sanctum.last_used_at_interval_seconds');

        return $token->last_used_at === null
            || $token->last_used_at->lte(now()->subSeconds($interval));
    }
}
