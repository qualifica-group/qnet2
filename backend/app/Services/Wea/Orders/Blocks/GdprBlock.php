<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders\Blocks;

use App\Services\Wea\Orders\Blocks\Support\AttributeBlock;

/**
 * Block of `filter_service=6` (GDPR, 5 keys): legacy `buildSelectColumns` L1301-1306 (spec 0464).
 */
final class GdprBlock extends AttributeBlock
{
    protected function fields(): array
    {
        return [
            'stato_pagamento' => [self::PAYMENT_STATUS],
            'accordo_pagamento' => [self::PAYMENT_AGREEMENT],
            'insoluti' => [self::PAYMENT_UNPAID],
            'gdpr_ultima_chiamata' => [self::DATE, 'gdpr_ultima_chiamata'],
            'gdpr_richiamo' => [self::DATE, 'gdpr_richiamo'],
        ];
    }
}
