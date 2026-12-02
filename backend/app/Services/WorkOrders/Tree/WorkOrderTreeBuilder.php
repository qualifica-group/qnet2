<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\Tree;

use App\Enums\WorkOrderTreeDimension;
use App\Models\User;
use App\Tables\WorkOrders\WorkOrderAmountColumns;

/**
 * The Commesse "Albero" (spec 0445): the visible processing commesse grouped on
 * up to five levels, every node with its totals. A commessa with several values
 * of a level (D-4) sits under each of them, and every node counts it once: the
 * totals are summed over the node's distinct commesse, never over its children.
 * Nodes come flat, each parent before its children, with their `path`.
 */
final class WorkOrderTreeBuilder
{
    public const int MAX_LEVELS = 5;

    /** Key of the node gathering the commesse without a value for the level. */
    public const string NONE_KEY = 'none';

    /** Between dimension and key in a path step: `registry:12`. */
    public const string STEP_SEPARATOR = ':';

    public function __construct(
        private readonly WorkOrderTreeKeys $keys,
        private readonly WorkOrderTreeAmounts $amounts,
        private readonly WorkOrderTreeLabels $labels,
        private readonly WorkOrderTreeScope $scope,
    ) {}

    /**
     * @param  array<int, WorkOrderTreeDimension>  $levels
     * @return array<string, mixed>
     */
    public function handle(array $levels, ?int $parentCategoryId, User $actor): array
    {
        // Step 1: the visible processing commesse, narrowed to the page's parent category (D-3)
        $ids = $this->scope->ids($parentCategoryId, $actor);

        // Step 2: the group keys and, for whoever sees them, the amounts (D-11)
        $loaded = $this->keys->load($ids, $levels);
        $amountsVisible = WorkOrderAmountColumns::isVisibleTo($actor);
        $amounts = $amountsVisible ? $this->amounts->load($ids) : null;

        // Step 3: the nodes, each parent before its children
        $nodes = [];
        $this->appendLevel($nodes, $loaded['ids'], $levels, 0, [], $loaded['keys'], $amounts);

        // Step 4: the names of the entity nodes
        $this->applyLabels($nodes);

        return [
            'levels' => array_map(static fn (WorkOrderTreeDimension $level): string => $level->value, $levels),
            'amounts_visible' => $amountsVisible,
            'generated_at' => now()->toIso8601String(),
            'total' => $this->totals($loaded['ids'], $loaded['keys'], $amounts),
            'nodes' => $nodes,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, int>  $workOrderIds
     * @param  array<int, WorkOrderTreeDimension>  $levels
     * @param  array<int, string>  $parentPath
     * @param  array<string, array<int, array<int, string>>>  $keys
     * @param  array{revenue: array<int, int>, cost: array<int, int>, collected: array<int, int>}|null  $amounts
     */
    private function appendLevel(array &$nodes, array $workOrderIds, array $levels, int $depth, array $parentPath, array $keys, ?array $amounts): void
    {
        $dimension = $levels[$depth]->value;
        $groups = [];

        foreach ($workOrderIds as $id) {
            foreach ($keys[$dimension][$id] ?? [self::NONE_KEY] as $key) {
                $groups[$key][] = $id;
            }
        }

        foreach ($groups as $key => $members) {
            $key = (string) $key;
            $path = [...$parentPath, $dimension.self::STEP_SEPARATOR.$key];
            $nodes[] = ['path' => $path, 'label' => null, ...$this->totals($members, $keys, $amounts)];

            if ($depth + 1 < count($levels)) {
                $this->appendLevel($nodes, $members, $levels, $depth + 1, $path, $keys, $amounts);
            }
        }
    }

    /**
     * @param  array<int, int>  $workOrderIds
     * @param  array<string, array<int, array<int, string>>>  $keys
     * @param  array{revenue: array<int, int>, cost: array<int, int>, collected: array<int, int>}|null  $amounts
     * @return array{work_orders: int, revenue_cents: int|null, mol_cents: int|null, collected_cents: int|null, clients: int}
     */
    private function totals(array $workOrderIds, array $keys, ?array $amounts): array
    {
        $clients = [];
        $revenue = 0;
        $cost = 0;
        $collected = 0;

        foreach ($workOrderIds as $id) {
            foreach ($keys[WorkOrderTreeDimension::Registry->value][$id] ?? [] as $registry) {
                $clients[$registry] = true;
            }

            if ($amounts !== null) {
                $revenue += $amounts['revenue'][$id] ?? 0;
                $cost += $amounts['cost'][$id] ?? 0;
                $collected += $amounts['collected'][$id] ?? 0;
            }
        }

        return [
            'work_orders' => count($workOrderIds),
            'revenue_cents' => $amounts === null ? null : $revenue,
            'mol_cents' => $amounts === null ? null : $revenue - $cost,
            'collected_cents' => $amounts === null ? null : $collected,
            'clients' => count($clients),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     */
    private function applyLabels(array &$nodes): void
    {
        $keysByDimension = [];

        foreach ($nodes as $node) {
            [$dimension, $key] = $this->lastStep($node['path']);

            if ($key !== self::NONE_KEY) {
                $keysByDimension[$dimension][$key] = $key;
            }
        }

        $labels = $this->labels->resolve(array_map('array_values', $keysByDimension));

        foreach ($nodes as &$node) {
            [$dimension, $key] = $this->lastStep($node['path']);
            $node['label'] = $labels[$dimension][$key] ?? null;
        }
        unset($node);
    }

    /**
     * @param  array<int, string>  $path
     * @return array{0: string, 1: string} the node's own dimension and key
     */
    private function lastStep(array $path): array
    {
        [$dimension, $key] = explode(self::STEP_SEPARATOR, (string) end($path), 2);

        return [$dimension, $key];
    }
}
