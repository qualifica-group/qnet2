<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Services\ProductLines\EffectiveBusinessFunctions;

/**
 * A write to a product category (its parent or business function) or to a
 * business function (its name) changes the effective business function of the
 * rows (spec 0446): the in-request memo is dropped, so a later read in the same
 * request sees the new tree.
 */
trait FlushesEffectiveBusinessFunctions
{
    protected static function bootFlushesEffectiveBusinessFunctions(): void
    {
        $flush = static fn () => app(EffectiveBusinessFunctions::class)->flush();

        static::saved($flush);
        static::deleted($flush);
    }
}
