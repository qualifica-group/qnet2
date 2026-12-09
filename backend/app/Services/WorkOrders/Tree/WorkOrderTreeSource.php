<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\Tree;

use App\Enums\TreeDimension;
use App\Enums\WorkOrderType;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Tree\TreeRecords;
use App\Services\Tree\TreeSource;
use App\Tables\WorkOrders\WorkOrderAmountColumns;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The Commesse "Albero" (spec 0445) on the shared tree (spec 0447): the
 * visible processing commesse, the amounts only for whoever sees them on the
 * grid (D-11). Values: revenue, MOL (revenue - cost) and collected, in cents.
 * ProjectWorkOrderTreeSource is the same tree on the project commesse.
 */
class WorkOrderTreeSource implements TreeSource
{
    private const int CHUNK = 1000;

    public function __construct(
        private readonly WorkOrderTreeScope $scope,
        private readonly WorkOrderTreeKeys $keys,
        private readonly WorkOrderTreeAmounts $amounts,
    ) {}

    public function dimensions(): array
    {
        return [
            TreeDimension::BusinessFunction, TreeDimension::ParentCategory, TreeDimension::SubCategory,
            TreeDimension::Company, TreeDimension::CompanySite, TreeDimension::OperationalSite,
            TreeDimension::WorkPhase, TreeDimension::WorkflowStatus, TreeDimension::Supervisor,
            TreeDimension::Commercial, TreeDimension::CommercialPartner, TreeDimension::Reporter, TreeDimension::Registry,
        ];
    }

    public function canViewAny(User $actor): bool
    {
        return $actor->can('viewAny', WorkOrder::class);
    }

    /** The commesse type the tree lists. */
    protected function type(): WorkOrderType
    {
        return WorkOrderType::Processing;
    }

    public function ids(?int $parentCategoryId, User $actor): QueryBuilder
    {
        return $this->scope->ids($this->type(), $parentCategoryId, $actor);
    }

    public function keys(QueryBuilder $ids, array $dimensions): array
    {
        return $this->keys->load($ids, $dimensions);
    }

    public function values(QueryBuilder $ids, User $actor): array
    {
        if (! WorkOrderAmountColumns::isVisibleTo($actor)) {
            return ['revenue_cents' => null, 'mol_cents' => null, 'collected_cents' => null];
        }

        $amounts = $this->amounts->load($ids);
        $mol = $amounts['revenue'];

        foreach ($amounts['cost'] as $id => $cost) {
            $mol[$id] = ($mol[$id] ?? 0) - $cost;
        }

        return ['revenue_cents' => $amounts['revenue'], 'mol_cents' => $mol, 'collected_cents' => $amounts['collected']];
    }

    public function labelSources(): array
    {
        return [TreeDimension::WorkflowStatus->value => ['work_order_workflow_statuses', 'name']];
    }

    public function recordDimensions(): array
    {
        return [TreeDimension::WorkflowStatus];
    }

    public function records(array $ids, array $keys, array $names, array $values): array
    {
        $registry = TreeDimension::Registry->value;
        $workflow = TreeDimension::WorkflowStatus->value;
        $rows = [];

        foreach (array_chunk($ids, self::CHUNK) as $chunk) {
            foreach (DB::table('work_orders')->whereIn('id', $chunk)->orderByDesc('id')->get(['id', 'code', 'title', 'work_phase']) as $workOrder) {
                $id = (int) $workOrder->id;
                $rows[] = [
                    'id' => $id,
                    'code' => $workOrder->code,
                    'title' => $workOrder->title,
                    'client' => TreeRecords::joinedNames($keys[$registry][$id] ?? [], $names[$registry] ?? []),
                    'work_phase' => $workOrder->work_phase,
                    'workflow_status' => TreeRecords::joinedNames($keys[$workflow][$id] ?? [], $names[$workflow] ?? []),
                    ...TreeRecords::valuesOf($id, $values),
                ];
            }
        }

        usort($rows, static fn (array $a, array $b): int => $b['id'] <=> $a['id']);

        return $rows;
    }
}
