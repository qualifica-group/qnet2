<?php

declare(strict_types=1);

namespace App\Services\Tree;

use App\Enums\TreeDimension;
use App\Models\User;

/**
 * The "Albero" of a module (specs 0445, 0447): its visible records grouped on
 * up to five levels, every node with its totals. A record with several values
 * of a level sits under each of them, and every node counts it once: the
 * totals are summed over the node's distinct records, never over its children.
 * Nodes come flat, each parent before its children, with their `path`.
 */
final class TreeBuilder
{
    public const int MAX_LEVELS = 5;

    /** Key of the node gathering the records without a value for the level. */
    public const string NONE_KEY = 'none';

    /** Between dimension and key in a path step: `registry:12`. */
    public const string STEP_SEPARATOR = ':';

    public function __construct(private readonly TreeLabels $labels) {}

    /**
     * @param  array<int, TreeDimension>  $levels
     * @return array<string, mixed>
     */
    public function handle(TreeSource $source, array $levels, ?int $parentCategoryId, User $actor): array
    {
        // Step 1: the visible records, narrowed to the page's parent category
        $ids = $source->ids($parentCategoryId, $actor);

        // Step 2: the group keys and the values the actor may see
        $loaded = $source->keys($ids, $levels);
        $values = $source->values($ids, $actor);

        // Step 3: the nodes, each parent before its children
        $nodes = [];
        $this->appendLevel($nodes, $loaded['ids'], $levels, 0, [], $loaded['keys'], $values);

        // Step 4: the names of the entity nodes
        $this->applyLabels($nodes, $source);

        return [
            'levels' => array_map(static fn (TreeDimension $level): string => $level->value, $levels),
            'generated_at' => now()->toIso8601String(),
            'total' => self::totals($loaded['ids'], $loaded['keys'], $values),
            'nodes' => $nodes,
        ];
    }

    /**
     * Whether record $id sits under the node of $steps: every step matches one
     * of its keys ("none" the records without a value for that level).
     *
     * @param  array<int, array{0: TreeDimension, 1: string}>  $steps
     * @param  array<string, array<int, array<int, string>>>  $keys
     */
    public static function isUnder(int $id, array $steps, array $keys): bool
    {
        foreach ($steps as [$dimension, $key]) {
            if (! in_array($key, $keys[$dimension->value][$id] ?? [self::NONE_KEY], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, int>  $recordIds
     * @param  array<int, TreeDimension>  $levels
     * @param  array<int, string>  $parentPath
     * @param  array<string, array<int, array<int, string>>>  $keys
     * @param  array<string, array<int, int>|null>  $values
     */
    private function appendLevel(array &$nodes, array $recordIds, array $levels, int $depth, array $parentPath, array $keys, array $values): void
    {
        $dimension = $levels[$depth]->value;
        $groups = [];

        foreach ($recordIds as $id) {
            foreach ($keys[$dimension][$id] ?? [self::NONE_KEY] as $key) {
                $groups[$key][] = $id;
            }
        }

        foreach ($groups as $key => $members) {
            $path = [...$parentPath, $dimension.self::STEP_SEPARATOR.$key];
            $nodes[] = ['path' => $path, 'label' => null, ...self::totals($members, $keys, $values)];

            if ($depth + 1 < count($levels)) {
                $this->appendLevel($nodes, $members, $levels, $depth + 1, $path, $keys, $values);
            }
        }
    }

    /**
     * @param  array<int, int>  $recordIds
     * @param  array<string, array<int, array<int, string>>>  $keys
     * @param  array<string, array<int, int>|null>  $values
     * @return array{count: int, clients: int, values: array<string, int|null>}
     */
    private static function totals(array $recordIds, array $keys, array $values): array
    {
        $clients = [];
        $sums = array_map(static fn (?array $perRecord): ?int => $perRecord === null ? null : 0, $values);

        foreach ($recordIds as $id) {
            foreach ($keys[TreeDimension::Registry->value][$id] ?? [] as $registry) {
                $clients[$registry] = true;
            }

            foreach ($values as $name => $perRecord) {
                if ($perRecord !== null) {
                    $sums[$name] += $perRecord[$id] ?? 0;
                }
            }
        }

        return ['count' => count($recordIds), 'clients' => count($clients), 'values' => $sums];
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     */
    private function applyLabels(array &$nodes, TreeSource $source): void
    {
        $keysByDimension = [];

        foreach ($nodes as $node) {
            [$dimension, $key] = self::lastStep($node['path']);

            if ($key !== self::NONE_KEY) {
                $keysByDimension[$dimension][$key] = $key;
            }
        }

        $labels = $this->labels->resolve(array_map('array_values', $keysByDimension), $source);

        foreach ($nodes as &$node) {
            [$dimension, $key] = self::lastStep($node['path']);
            $node['label'] = $labels[$dimension][$key] ?? null;
        }
        unset($node);
    }

    /**
     * @param  array<int, string>  $path
     * @return array{0: string, 1: string} the node's own dimension and key
     */
    private static function lastStep(array $path): array
    {
        [$dimension, $key] = explode(self::STEP_SEPARATOR, (string) end($path), 2);

        return [$dimension, $key];
    }
}
