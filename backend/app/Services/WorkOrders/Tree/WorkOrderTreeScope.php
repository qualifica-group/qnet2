<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\Tree;

use App\Enums\WorkOrderType;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\WorkOrders\WorkOrderVisibilityScope;
use App\Tables\Shared\PresetListFilters;
use App\Tables\WorkOrders\WorkOrderAdvancedFilterApplier;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * The commesse of the Albero (spec 0445, D-3): the ones of one type (processing
 * on Commesse, project on Commesse di Progetto) the actor may see, narrowed to
 * the parent category of the menu page. Shared by the tree and by the list of
 * a node's commesse, so the two always agree.
 */
final class WorkOrderTreeScope
{
    public function __construct(private readonly WorkOrderAdvancedFilterApplier $filters) {}

    /** Select of the commesse ids, to be used as a subquery. */
    public function ids(WorkOrderType $type, ?int $parentCategoryId, User $actor): QueryBuilder
    {
        $query = WorkOrder::query()->where('work_orders.type', $type->value);
        WorkOrderVisibilityScope::scopeToActor($query, $actor);

        if ($parentCategoryId !== null) {
            $this->filters->apply($query, PresetListFilters::PARENT_CATEGORY, [$parentCategoryId], $actor);
        }

        return $query->select('work_orders.id')->toBase();
    }
}
