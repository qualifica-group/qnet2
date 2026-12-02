<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\Tree;

use App\Enums\WorkOrderTreeDimension;
use App\Models\User;
use App\Tables\WorkOrders\WorkOrderAmountColumns;
use Illuminate\Support\Facades\DB;

/**
 * The commesse of one Albero node (spec 0445, D-15): those of the tree whose
 * keys match every step of the node's path (a multi-valued level matches any
 * of its values, "none" the commesse without one), with the client, the
 * statuses and, for whoever sees them, the amounts. An empty path is the
 * whole tree (the Totale row). Newest first.
 */
final class WorkOrderTreeMembers
{
    private const int CHUNK = 1000;

    private const string CLIENT_SEPARATOR = ', ';

    public function __construct(
        private readonly WorkOrderTreeScope $scope,
        private readonly WorkOrderTreeKeys $keys,
        private readonly WorkOrderTreeAmounts $amounts,
        private readonly WorkOrderTreeLabels $labels,
    ) {}

    /**
     * @param  array<int, array{0: WorkOrderTreeDimension, 1: string}>  $steps  the node's path: dimension and key
     * @return array{amounts_visible: bool, work_orders: array<int, array<string, mixed>>}
     */
    public function handle(array $steps, ?int $parentCategoryId, User $actor): array
    {
        // Step 1: the tree's commesse with the keys of the path and of the shown statuses
        $ids = $this->scope->ids($parentCategoryId, $actor);
        $loaded = $this->keys->load($ids, [...array_column($steps, 0), WorkOrderTreeDimension::WorkflowStatus]);

        // Step 2: those under the node
        $members = array_values(array_filter(
            $loaded['ids'],
            static fn (int $id): bool => self::isUnder($id, $steps, $loaded['keys']),
        ));

        // Step 3: the amounts, for whoever sees them (D-11)
        $amountsVisible = WorkOrderAmountColumns::isVisibleTo($actor);
        $amounts = $amountsVisible && $members !== [] ? $this->amounts->load($ids) : null;

        // Step 4: one row per commessa
        return [
            'amounts_visible' => $amountsVisible,
            'work_orders' => $this->rows($members, $loaded['keys'], $amounts, $amountsVisible),
        ];
    }

    /**
     * @param  array<int, array{0: WorkOrderTreeDimension, 1: string}>  $steps
     * @param  array<string, array<int, array<int, string>>>  $keys
     */
    private static function isUnder(int $id, array $steps, array $keys): bool
    {
        foreach ($steps as [$dimension, $key]) {
            if (! in_array($key, $keys[$dimension->value][$id] ?? [WorkOrderTreeBuilder::NONE_KEY], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, int>  $members
     * @param  array<string, array<int, array<int, string>>>  $keys
     * @param  array{revenue: array<int, int>, cost: array<int, int>, collected: array<int, int>}|null  $amounts
     * @return array<int, array<string, mixed>>
     */
    private function rows(array $members, array $keys, ?array $amounts, bool $amountsVisible): array
    {
        $registry = WorkOrderTreeDimension::Registry->value;
        $workflow = WorkOrderTreeDimension::WorkflowStatus->value;
        $names = $this->labels->resolve([
            $registry => $this->keysOf($members, $keys[$registry] ?? []),
            $workflow => $this->keysOf($members, $keys[$workflow] ?? []),
        ]);
        $rows = [];

        foreach (array_chunk($members, self::CHUNK) as $chunk) {
            foreach (DB::table('work_orders')->whereIn('id', $chunk)->get(['id', 'code', 'title', 'work_phase']) as $workOrder) {
                $id = (int) $workOrder->id;
                $clients = array_filter(array_map(static fn (string $key): ?string => $names[$registry][$key] ?? null, $keys[$registry][$id] ?? []));
                $status = $keys[$workflow][$id][0] ?? null;
                $revenue = $amounts['revenue'][$id] ?? 0;
                $rows[] = [
                    'id' => $id,
                    'code' => $workOrder->code,
                    'title' => $workOrder->title,
                    'client' => $clients === [] ? null : implode(self::CLIENT_SEPARATOR, $clients),
                    'work_phase' => $workOrder->work_phase,
                    'workflow_status' => $status === null ? null : ($names[$workflow][$status] ?? null),
                    'revenue_cents' => $amountsVisible ? $revenue : null,
                    'mol_cents' => $amountsVisible ? $revenue - ($amounts['cost'][$id] ?? 0) : null,
                    'collected_cents' => $amountsVisible ? ($amounts['collected'][$id] ?? 0) : null,
                ];
            }
        }

        usort($rows, static fn (array $a, array $b): int => $b['id'] <=> $a['id']);

        return $rows;
    }

    /**
     * @param  array<int, int>  $members
     * @param  array<int, array<int, string>>  $keysById
     * @return array<int, string>
     */
    private function keysOf(array $members, array $keysById): array
    {
        $used = [];

        foreach ($members as $id) {
            foreach ($keysById[$id] ?? [] as $key) {
                $used[$key] = $key;
            }
        }

        return array_values(array_map('strval', $used));
    }
}
