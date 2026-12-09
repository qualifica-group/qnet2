<?php

declare(strict_types=1);

namespace App\Services\Tree;

use App\Enums\TreeDimension;
use App\Models\User;

/**
 * The records of one "Albero" node (specs 0445 D-15, 0447): those of the tree
 * whose keys match every step of the node's path, as the module's popup rows.
 * An empty path is the whole tree (the Totale row).
 */
final class TreeRecords
{
    private const string NAME_SEPARATOR = ', ';

    public function __construct(private readonly TreeLabels $labels) {}

    /**
     * @param  array<int, array{0: TreeDimension, 1: string}>  $steps  the node's path: dimension and key
     * @return array{records: array<int, array<string, mixed>>}
     */
    public function handle(TreeSource $source, array $steps, ?int $parentCategoryId, User $actor): array
    {
        // Step 1: the tree's records with the keys of the path and of the shown names
        $ids = $source->ids($parentCategoryId, $actor);
        $loaded = $source->keys($ids, array_values(array_unique([...array_column($steps, 0), ...$source->recordDimensions()], SORT_REGULAR)));

        // Step 2: those under the node
        $members = array_values(array_filter($loaded['ids'], static fn (int $id): bool => TreeBuilder::isUnder($id, $steps, $loaded['keys'])));

        if ($members === []) {
            return ['records' => []];
        }

        // Step 3: the names and the values the actor may see
        $shown = [TreeDimension::Registry, ...$source->recordDimensions()];
        $keysByDimension = [];

        foreach ($shown as $dimension) {
            $keysByDimension[$dimension->value] = self::keysOf($members, $loaded['keys'][$dimension->value] ?? []);
        }

        // Step 4: the module's rows
        return ['records' => $source->records($members, $loaded['keys'], $this->labels->resolve($keysByDimension, $source), $source->values($ids, $actor))];
    }

    /**
     * The names of a record's keys of one dimension, joined; null without any.
     *
     * @param  array<int, string>  $keys
     * @param  array<string, string>  $names
     */
    public static function joinedNames(array $keys, array $names): ?string
    {
        $found = array_filter(array_map(static fn (string $key): ?string => $names[$key] ?? null, $keys));

        return $found === [] ? null : implode(self::NAME_SEPARATOR, $found);
    }

    /**
     * The values of record $id, null where the actor may not see them.
     *
     * @param  array<string, array<int, int>|null>  $values
     * @return array<string, int|null>
     */
    public static function valuesOf(int $id, array $values): array
    {
        return array_map(static fn (?array $perRecord): ?int => $perRecord === null ? null : ($perRecord[$id] ?? 0), $values);
    }

    /**
     * @param  array<int, int>  $members
     * @param  array<int, array<int, string>>  $keysById
     * @return array<int, string>
     */
    private static function keysOf(array $members, array $keysById): array
    {
        $used = [];

        foreach ($members as $id) {
            foreach ($keysById[$id] ?? [] as $key) {
                $used[$key] = (string) $key;
            }
        }

        return array_values($used);
    }
}
