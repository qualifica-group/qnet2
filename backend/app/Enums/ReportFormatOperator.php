<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The comparison of a conditional formatting rule of the statistics (spec
 * 0453 D-2). `Between` includes both bounds and is the only one reading
 * the upper bound.
 */
enum ReportFormatOperator: string
{
    case GreaterThan = 'gt';
    case GreaterThanOrEqual = 'gte';
    case LessThan = 'lt';
    case LessThanOrEqual = 'lte';
    case Equal = 'eq';
    case NotEqual = 'neq';
    case Between = 'between';

    public function matches(int $cell, int $value, ?int $valueTo): bool
    {
        return match ($this) {
            self::GreaterThan => $cell > $value,
            self::GreaterThanOrEqual => $cell >= $value,
            self::LessThan => $cell < $value,
            self::LessThanOrEqual => $cell <= $value,
            self::Equal => $cell === $value,
            self::NotEqual => $cell !== $value,
            self::Between => $valueTo !== null && $cell >= $value && $cell <= $valueTo,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
