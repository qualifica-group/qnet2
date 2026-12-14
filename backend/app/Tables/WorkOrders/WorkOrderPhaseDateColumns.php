<?php

declare(strict_types=1);

namespace App\Tables\WorkOrders;

use App\Enums\WorkOrderWorkPhase;
use App\Models\WorkOrder;
use App\Services\Table\FilterApplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The phase dates of the commesse grid (spec 0459, D-6), read off the phase
 * history: the LAST entry into the phase, shown only while the commessa is in
 * it (or past it, for the planning date):
 * - `planned_at`: last entry into in_progress, empty while to_plan;
 * - `closed_at`: last entry into completed/cancelled, only while closed so;
 * - `terminated_at`: last entry into terminated, only while terminated.
 *
 * One correlated subquery per column feeds the cell (selected with the rows),
 * the filter and the sort alike; hidden by default.
 */
final class WorkOrderPhaseDateColumns
{
    public const string PLANNED_AT = 'planned_at';

    public const string CLOSED_AT = 'closed_at';

    public const string TERMINATED_AT = 'terminated_at';

    private const string DERIVED_TABLE = 'work_order_phase_dates';

    public function __construct(private readonly FilterApplier $filterApplier) {}

    public static function handles(string $columnId): bool
    {
        return array_key_exists($columnId, self::rules());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function columns(): array
    {
        return array_map(static fn (string $id): array => [
            'id' => $id,
            'label' => "workOrders.columns.{$id}",
            'type' => 'date',
            'visible' => false,
            'sortable' => true,
            'filterable' => true,
            'filterType' => 'date',
            'hasFilterValues' => false,
        ], array_keys(self::rules()));
    }

    /**
     * @return array<int, array{columnId: string, type: string}>
     */
    public static function filters(): array
    {
        return array_map(static fn (string $id): array => ['columnId' => $id, 'type' => 'date'], array_keys(self::rules()));
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function withDates(Builder $query): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select($query->getModel()->getTable().'.*');
        }

        foreach (array_keys(self::rules()) as $columnId) {
            $query->selectSub(self::dateSubquery($columnId), $columnId);
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    public static function project(WorkOrder $workOrder): array
    {
        $row = [];

        foreach (array_keys(self::rules()) as $columnId) {
            $row[$columnId] = $workOrder->getAttribute($columnId);
        }

        return $row;
    }

    /**
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $columnConfig
     * @param  array<string, mixed>  $filter
     */
    public function applyFilter(Builder $query, string $columnId, array $columnConfig, array $filter): void
    {
        $dates = WorkOrder::query()
            ->fromSub(
                WorkOrder::query()->select('work_orders.id')->selectSub(self::dateSubquery($columnId), $columnId)->toBase(),
                self::DERIVED_TABLE,
            )
            ->select(self::DERIVED_TABLE.'.id');

        $this->filterApplier->apply($dates, self::DERIVED_TABLE.'.'.$columnId, $columnConfig, $filter);

        $query->whereIn('work_orders.id', $dates);
    }

    /**
     * @param  Builder<Model>  $query
     */
    public function applySort(Builder $query, string $columnId, string $direction): void
    {
        $query->orderBy(self::dateSubquery($columnId), $direction);
    }

    /**
     * Column id => [phases entered, phases the commessa must be in now].
     *
     * @return array<string, array{0: array<int, string>, 1: array<int, string>}>
     */
    private static function rules(): array
    {
        $closed = [WorkOrderWorkPhase::Completed->value, WorkOrderWorkPhase::Cancelled->value];
        $terminated = [WorkOrderWorkPhase::Terminated->value];
        $pastPlanning = array_values(array_diff(WorkOrderWorkPhase::values(), [WorkOrderWorkPhase::ToPlan->value]));

        return [
            self::PLANNED_AT => [[WorkOrderWorkPhase::InProgress->value], $pastPlanning],
            self::CLOSED_AT => [$closed, $closed],
            self::TERMINATED_AT => [$terminated, $terminated],
        ];
    }

    private static function dateSubquery(string $columnId): QueryBuilder
    {
        [$entered, $current] = self::rules()[$columnId];

        return DB::table('work_order_phase_changes')
            ->selectRaw('MAX(work_order_phase_changes.changed_at)')
            ->whereColumn('work_order_phase_changes.work_order_id', 'work_orders.id')
            ->whereIn('work_order_phase_changes.to_phase', $entered)
            ->whereIn('work_orders.work_phase', $current);
    }
}
