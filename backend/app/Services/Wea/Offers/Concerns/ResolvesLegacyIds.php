<?php

declare(strict_types=1);

namespace App\Services\Wea\Offers\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Turns a legacy id received in a filter into the qnet-2 id (spec 0464, D-2).
 */
trait ResolvesLegacyIds
{
    /**
     * @param  class-string<Model>  $model
     * @return list<int> empty when no record carries that legacy id
     */
    private function idsByOldId(string $model, mixed $legacyId): array
    {
        return $model::query()->where('old_id', (int) $legacyId)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
    }
}
