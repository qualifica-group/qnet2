<?php

declare(strict_types=1);

namespace App\Tables\WorkOrderPhaseChanges;

/**
 * Columns of the read-only `work-order-phase-changes` domain (spec 0459, D-5).
 * `from_phase`, `to_phase`, `changed_at`, `origin` and `work_order_id` are real
 * columns; `work_order_code`, `work_order_title` and `changed_by` are derived
 * (WorkOrderPhaseChangeDerivedColumns).
 */
final class WorkOrderPhaseChangeColumnCatalog
{
    public const string WORK_ORDER_CODE = 'work_order_code';

    public const string WORK_ORDER_TITLE = 'work_order_title';

    public const string CHANGED_BY = 'changed_by';

    /** The badge columns over the working phase enum. */
    public const array PHASE_COLUMNS = ['from_phase', 'to_phase'];

    public const string ORIGIN = 'origin';

    private const string LABEL_PREFIX = 'workOrderPhaseChanges.columns.';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function columns(): array
    {
        return [
            self::column('work_order_id', 'number', 'number', visible: false),
            self::column(self::WORK_ORDER_CODE, 'text', 'text'),
            self::column(self::WORK_ORDER_TITLE, 'text', 'text'),
            self::column('from_phase', 'badge', 'set'),
            self::column('to_phase', 'badge', 'set'),
            self::column('changed_at', 'datetime', 'date'),
            self::column(self::CHANGED_BY, 'text', 'text'),
            self::column(self::ORIGIN, 'badge', 'set'),
        ];
    }

    /**
     * @return array<int, array{columnId: string, type: string}>
     */
    public static function filters(): array
    {
        return array_map(
            static fn (array $column): array => ['columnId' => $column['id'], 'type' => $column['filterType']],
            self::columns(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function column(string $id, string $type, string $filterType, bool $visible = true): array
    {
        return [
            'id' => $id,
            'label' => self::LABEL_PREFIX.$id,
            'type' => $type,
            'visible' => $visible,
            'sortable' => true,
            'filterable' => true,
            'filterType' => $filterType,
            'hasFilterValues' => false,
        ];
    }
}
