<?php

declare(strict_types=1);

namespace App\Tables\WorkOrderPhaseChanges;

use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Table\FilterApplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Filter and sort of the derived columns of `work-order-phase-changes`: the
 * commessa's code and title, the author's name. Each runs on a subquery over
 * an allow-listed column, never a row-multiplying JOIN.
 */
final class WorkOrderPhaseChangeDerivedColumns
{
    /** Column id => [model, label column, foreign key on work_order_phase_changes]. */
    private const array SOURCES = [
        WorkOrderPhaseChangeColumnCatalog::WORK_ORDER_CODE => [WorkOrder::class, 'code', 'work_order_id'],
        WorkOrderPhaseChangeColumnCatalog::WORK_ORDER_TITLE => [WorkOrder::class, 'title', 'work_order_id'],
        WorkOrderPhaseChangeColumnCatalog::CHANGED_BY => [User::class, 'name', 'changed_by'],
    ];

    public function __construct(private readonly FilterApplier $filterApplier) {}

    /**
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $columnConfig
     * @param  array<string, mixed>  $filter
     */
    public function applyFilter(Builder $query, string $columnId, array $columnConfig, array $filter): bool
    {
        if (! array_key_exists($columnId, self::SOURCES)) {
            return false;
        }

        [$model, $label, $foreignKey] = self::SOURCES[$columnId];
        $table = (new $model)->getTable();
        $ids = $model::query()->select("{$table}.id");
        $this->filterApplier->apply($ids, "{$table}.{$label}", $columnConfig, $filter);
        $query->whereIn("work_order_phase_changes.{$foreignKey}", $ids);

        return true;
    }

    /**
     * @param  Builder<Model>  $query
     */
    public function applySort(Builder $query, string $columnId, string $direction): bool
    {
        if (! array_key_exists($columnId, self::SOURCES)) {
            return false;
        }

        [$model, $label, $foreignKey] = self::SOURCES[$columnId];
        $table = (new $model)->getTable();
        $query->orderBy(
            DB::table($table)->select("{$table}.{$label}")->whereColumn("{$table}.id", "work_order_phase_changes.{$foreignKey}"),
            $direction,
        );

        return true;
    }
}
