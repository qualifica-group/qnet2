<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

/**
 * Exact decimal arithmetic for the amounts of the legacy order list (spec 0464, D-3): the
 * legacy sent MySQL DECIMALs as strings whose scale is fixed by the column types, so every
 * amount is formatted with the scale of its key, not of its data.
 */
final class OrderDecimal
{
    /** Working precision of the intermediate results: above the widest legacy scale. */
    private const int WORK_SCALE = 16;

    public const int SCALE_COST = 4;

    public const int SCALE_REVENUE = 9;

    public const int SCALE_MONEY = 2;

    public const int SCALE_REVENUE_PERCENT = 13;

    public const int SCALE_COST_PERCENT = 8;

    public static function add(string $a, string $b): string
    {
        return bcadd($a, $b, self::WORK_SCALE);
    }

    public static function sub(string $a, string $b): string
    {
        return bcsub($a, $b, self::WORK_SCALE);
    }

    public static function mul(string $a, string $b): string
    {
        return bcmul($a, $b, self::WORK_SCALE);
    }

    public static function div(string $a, string $b): string
    {
        return bcdiv($a, $b, self::WORK_SCALE);
    }

    /**
     * The value written with exactly `$scale` decimals, rounded half away from zero as MySQL
     * rounds a DECIMAL result (a division is the only step that can lose digits).
     */
    public static function fixed(string $value, int $scale): string
    {
        $half = '0.'.str_repeat('0', $scale).'5';
        $result = bcadd($value, str_starts_with($value, '-') ? '-'.$half : $half, $scale);

        return bccomp($result, '0', $scale) === 0 ? bcadd('0', '0', $scale) : $result;
    }

    /** A database or PHP number as the plain decimal text bcmath accepts. */
    public static function text(string|int|float|null $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        // bcmath rejects exponent notation, which a float (or a float-typed driver value) may print
        if (is_float($value) || (is_string($value) && stripos($value, 'e') !== false)) {
            return rtrim(rtrim(sprintf('%.8F', (float) $value), '0'), '.') ?: '0';
        }

        return (string) $value;
    }
}
