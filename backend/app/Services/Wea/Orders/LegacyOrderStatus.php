<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Enums\WorkOrderType;
use App\Enums\WorkOrderWorkPhase;

/**
 * The legacy `orders.status` (1..5) and its labels, rebuilt from the qnet-2 working phase
 * (spec 0395: `work_phase` is the legacy status, moved by the tracker and the import), and
 * the legacy `tipo_commessa` text of the commessa type.
 */
final class LegacyOrderStatus
{
    /** @var array<string, int> */
    private const array CODES = [
        'to_plan' => 1,
        'in_progress' => 2,
        'completed' => 3,
        'cancelled' => 4,
        'terminated' => 5,
    ];

    /** @var array<int, string> the exact strings of the legacy CASE (OrderController L1174-1181) */
    private const array LABELS = [
        1 => 'Da pianificare',
        2 => 'In Lavorazione',
        3 => 'Chiusa',
        4 => 'Annullato',
        5 => 'Disdetta',
    ];

    /** @var array<string, string> */
    private const array TYPES = [
        'processing' => 'Lavorazione',
        'project' => 'Progetto',
    ];

    public static function code(WorkOrderWorkPhase $phase): int
    {
        return self::CODES[$phase->value];
    }

    public static function label(WorkOrderWorkPhase $phase): string
    {
        return self::LABELS[self::code($phase)];
    }

    /** The phase of a legacy status filter value; null for the "all" value (-1). */
    public static function phase(int $code): ?WorkOrderWorkPhase
    {
        $phase = array_search($code, self::CODES, true);

        return $phase === false ? null : WorkOrderWorkPhase::from($phase);
    }

    public static function type(WorkOrderType $type): string
    {
        return self::TYPES[$type->value];
    }
}
