<?php

declare(strict_types=1);

namespace App\Services\Tree;

use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Building blocks of the per-record key maps of the "Albero" sources
 * (spec 0447): record id => list of string keys, null values dropped.
 */
final class TreeKeyMaps
{
    /**
     * Distinct (record, value) pairs of $query grouped by record.
     *
     * @return array<int, array<int, string>>
     */
    public static function pairs(QueryBuilder $query, string $recordColumn, string $valueColumn): array
    {
        $rows = $query->whereNotNull($valueColumn)
            ->distinct()
            ->select([$recordColumn.' as record_id', $valueColumn.' as group_key'])
            ->get();
        $keys = [];

        foreach ($rows as $row) {
            $keys[(int) $row->record_id][] = (string) $row->group_key;
        }

        return $keys;
    }

    /**
     * One key per record from a column of rows already loaded.
     *
     * @param  iterable<object>  $rows
     * @return array<int, array<int, string>>
     */
    public static function own(iterable $rows, string $column): array
    {
        $keys = [];

        foreach ($rows as $row) {
            if ($row->{$column} !== null) {
                $keys[(int) $row->id] = [(string) $row->{$column}];
            }
        }

        return $keys;
    }

    /**
     * @param  array<int, array<int, string>>  ...$maps
     * @return array<int, array<int, string>>
     */
    public static function merge(array ...$maps): array
    {
        $merged = [];

        foreach ($maps as $map) {
            foreach ($map as $recordId => $keys) {
                $merged[$recordId] = array_values(array_unique([...($merged[$recordId] ?? []), ...$keys]));
            }
        }

        return $merged;
    }

    /**
     * Each record's keys translated through $map; keys missing from it are dropped.
     *
     * @param  array<int, array<int, string>>  $keys
     * @param  array<int|string, string>  $map
     * @return array<int, array<int, string>>
     */
    public static function translate(array $keys, array $map): array
    {
        $translated = [];

        foreach ($keys as $recordId => $recordKeys) {
            $values = array_values(array_unique(array_filter(array_map(static fn (string $key): ?string => $map[$key] ?? null, $recordKeys))));

            if ($values !== []) {
                $translated[$recordId] = $values;
            }
        }

        return $translated;
    }

    /**
     * Status id => the lowest id among the statuses of the same name in
     * $table, so omonymous statuses of different workflows fall in one group.
     *
     * @return array<int, string>
     */
    public static function canonicalByName(string $table): array
    {
        $statuses = DB::table($table)->orderBy('id')->get(['id', 'name']);
        $canonical = [];

        foreach ($statuses as $status) {
            $canonical[(string) $status->name] ??= (string) $status->id;
        }

        return $statuses->mapWithKeys(static fn (object $status): array => [(int) $status->id => $canonical[(string) $status->name]])->all();
    }

    /**
     * Euros (a decimal column) to integer cents.
     */
    public static function cents(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
