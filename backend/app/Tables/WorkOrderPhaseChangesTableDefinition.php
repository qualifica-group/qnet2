<?php

declare(strict_types=1);

namespace App\Tables;

use App\Enums\WorkOrderPhaseChangeOrigin;
use App\Enums\WorkOrderType;
use App\Enums\WorkOrderWorkPhase;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPhaseChange;
use App\Services\WorkOrders\WorkOrderTypeAccess;
use App\Services\WorkOrders\WorkOrderVisibilityScope;
use App\Tables\WorkOrderPhaseChanges\WorkOrderPhaseChangeColumnCatalog;
use App\Tables\WorkOrderPhaseChanges\WorkOrderPhaseChangeDerivedColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Read-only `work-order-phase-changes` domain (spec 0459, D-5): the phase
 * history of every commessa the actor sees, for the bulk read of the API (no
 * menu page). No editable cell, no action. Allowed to whoever lists at least
 * one type of commessa; rows follow WorkOrderVisibilityScope and the types the
 * actor may list, exactly like the Commesse grid.
 */
class WorkOrderPhaseChangesTableDefinition extends AbstractTableDefinition
{
    private const string PHASE_ENUM_KEY = 'work_order_work_phase';

    private const string ORIGIN_ENUM_KEY = 'work_order_phase_change_origin';

    private const int PAGE_SIZE = 50;

    public function __construct(private readonly WorkOrderPhaseChangeDerivedColumns $derivedColumns) {}

    public function domain(): string
    {
        return 'work-order-phase-changes';
    }

    /**
     * @return class-string<WorkOrderPhaseChange>
     */
    public function modelClass(): string
    {
        return WorkOrderPhaseChange::class;
    }

    public function authorizeViewAny(User $actor): bool
    {
        foreach (WorkOrderType::cases() as $type) {
            if ($actor->can(WorkOrderTypeAccess::viewAnyPermission($type))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return Builder<WorkOrderPhaseChange>
     */
    public function baseQuery(): Builder
    {
        $actor = Auth::user();
        $visible = WorkOrderTypeAccess::scopeToListableTypes(
            WorkOrderVisibilityScope::scopeToActor(WorkOrder::query()->select('work_orders.id'), $actor),
            $actor,
        );

        return WorkOrderPhaseChange::query()
            ->with(['workOrder:id,code,title', 'changedBy:id,name'])
            ->whereIn('work_order_phase_changes.work_order_id', $visible);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function columns(): array
    {
        return WorkOrderPhaseChangeColumnCatalog::columns();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function filters(): array
    {
        return WorkOrderPhaseChangeColumnCatalog::filters();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function actions(): array
    {
        return [];
    }

    /**
     * @return array<int, string>
     */
    public function actionsFor(User $actor, Model $row): array
    {
        return [];
    }

    /**
     * @return array<int, array{columnId: string, direction: string}>
     */
    public function defaultSort(): array
    {
        return [['columnId' => 'changed_at', 'direction' => 'desc']];
    }

    /**
     * @return array{limit: int}
     */
    public function defaultPagination(): array
    {
        return ['limit' => self::PAGE_SIZE];
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    protected function badgesFor(string $columnId, User $actor): ?array
    {
        return match (true) {
            in_array($columnId, WorkOrderPhaseChangeColumnCatalog::PHASE_COLUMNS, true) => array_map(static fn ($meta): array => $meta->toArray(), WorkOrderWorkPhase::options()),
            $columnId === WorkOrderPhaseChangeColumnCatalog::ORIGIN => array_map(static fn ($meta): array => $meta->toArray(), WorkOrderPhaseChangeOrigin::options()),
            default => null,
        };
    }

    protected function enumKeyFor(string $columnId, User $actor): ?string
    {
        return match (true) {
            in_array($columnId, WorkOrderPhaseChangeColumnCatalog::PHASE_COLUMNS, true) => self::PHASE_ENUM_KEY,
            $columnId === WorkOrderPhaseChangeColumnCatalog::ORIGIN => self::ORIGIN_ENUM_KEY,
            default => null,
        };
    }

    /**
     * @param  Builder<WorkOrderPhaseChange>  $query
     * @param  array<string, mixed>  $columnConfig
     * @param  array<string, mixed>  $filter
     */
    public function applyDerivedFilter(Builder $query, string $columnId, array $columnConfig, array $filter): bool
    {
        return $this->derivedColumns->applyFilter($query, $columnId, $columnConfig, $filter);
    }

    /**
     * @param  Builder<WorkOrderPhaseChange>  $query
     */
    public function applyDerivedSort(Builder $query, string $columnId, string $direction): bool
    {
        return $this->derivedColumns->applySort($query, $columnId, $direction);
    }

    /**
     * @return array<string, mixed>
     */
    public function mapRow(User $actor, Model $row): array
    {
        /** @var WorkOrderPhaseChange $row */
        return [
            'id' => $row->id,
            'work_order_id' => $row->work_order_id,
            WorkOrderPhaseChangeColumnCatalog::WORK_ORDER_CODE => $row->workOrder?->code,
            WorkOrderPhaseChangeColumnCatalog::WORK_ORDER_TITLE => $row->workOrder?->title,
            'from_phase' => $row->from_phase?->value,
            'to_phase' => $row->to_phase->value,
            'changed_at' => $row->changed_at,
            WorkOrderPhaseChangeColumnCatalog::CHANGED_BY => $row->changedBy?->name,
            WorkOrderPhaseChangeColumnCatalog::ORIGIN => $row->origin->value,
        ];
    }
}
