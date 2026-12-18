<?php

declare(strict_types=1);

namespace App\Services\Wea\Offers;

/**
 * A DECIMAL(x, scale) column the way the legacy API sent it: a string with that many decimals.
 */
final class OfferDecimal
{
    public const int AMOUNT_SCALE = 3;

    public const int PRICE_SCALE = 2;

    public static function format(string|float|int|null $value, int $scale): ?string
    {
        return $value === null ? null : number_format((float) $value, $scale, '.', '');
    }
}
