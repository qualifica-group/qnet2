<?php

declare(strict_types=1);

namespace App\Services\Wea\Customers;

use App\Models\Registry;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

/**
 * Activity log entries per registry of a page, in one query: the qnet-2 counterpart of
 * the legacy `log_notes_count` (entries of the company's change log).
 */
final class CustomerLogCounts
{
    /**
     * @param  Collection<int, Registry>  $registries
     * @return array<int, int> registry id => entries
     */
    public function forRegistries(Collection $registries): array
    {
        return Activity::query()
            ->selectRaw('subject_id, count(*) as entries')
            ->where('subject_type', (new Registry)->getMorphClass())
            ->whereIn('subject_id', $registries->modelKeys())
            ->groupBy('subject_id')
            ->pluck('entries', 'subject_id')
            ->map(static fn ($count): int => (int) $count)
            ->all();
    }
}
