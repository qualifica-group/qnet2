<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders\Blocks;

use App\Services\Wea\Orders\Blocks\Support\AttributeBlock;

/**
 * Block of `filter_service=13` (Partnership sedi, 5 keys): legacy `buildSelectColumns` L1361-1366 (spec 0464).
 */
final class PartnershipSiteBlock extends AttributeBlock
{
    protected function fields(): array
    {
        return [
            'ps_data_prevista_fine' => [self::DATE, 'ps_data_prevista_fine'],
            'ps_stato_avanzamento_lavorazione' => [self::OPTION_NUMBER, 'ps_stato_avanzamento_lavorazione'],
            'ps_sede_operativa' => [self::TEXT, 'ps_sede_operativa'],
            'ps_societa_da_accreditare' => [self::TEXT_OR_EMPTY, 'ps_societa_da_accreditare'],
            'ps_numero_di_sede' => [self::TEXT, 'ps_numero_di_sede'],
        ];
    }
}
