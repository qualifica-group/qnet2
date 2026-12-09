<?php

declare(strict_types=1);

namespace App\Tables\Support;

/**
 * Switches off the Set Filter's blank-entry lookups ("(Vuoti)": one EXISTS
 * query per column) while a caller only needs the value count.
 *
 * TableLargeValueColumnsService probes every filterable column of a grid and
 * reads only `hasMore`, which TableService::capValues() computes without the
 * blank entry: the lookups cost ~40-57 ms a column on the request management
 * grid (measured 2026-11-30 on a production copy) and could not change it.
 * Every lookup (generic engine, HandlesBlankSetFilter, SetExpressionQuery)
 * asks isSkipped() first. Request-scoped by construction: the flag is set
 * only inside skipping() and always restored.
 */
final class BlankEntryLookup
{
    private static bool $skipped = false;

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public static function skipping(callable $callback): mixed
    {
        $previous = self::$skipped;
        self::$skipped = true;

        try {
            return $callback();
        } finally {
            self::$skipped = $previous;
        }
    }

    public static function isSkipped(): bool
    {
        return self::$skipped;
    }
}
