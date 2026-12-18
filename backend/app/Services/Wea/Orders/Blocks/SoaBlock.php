<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders\Blocks;

use App\Services\Wea\Orders\Blocks\Support\AttributeBlock;

/**
 * Block of `filter_service=3` (SOA, 12 keys): legacy `buildSelectColumns` L1287-1300 (spec 0464).
 */
final class SoaBlock extends AttributeBlock
{
    protected function fields(): array
    {
        return [
            'stato_pagamento' => [self::PAYMENT_STATUS],
            'soa_ultima_chiamata' => [self::DATE, 'soa_ultima_chiamata'],
            'soa_inizio_lavorazione' => [self::DATE, 'soa_inizio_lavorazione'],
            'soa_fine_lavorazione' => [self::DATE, 'soa_fine_lavorazione'],
            'soa_invio_contratto' => [self::FLAG_OR_NULL, 'soa_invio_contratto'],
            'soa_aggiorna_settimanale' => [self::FLAG_OR_NULL, 'soa_aggiorna_settimanale'],
            'soa_data_firma' => [self::DATE, 'soa_data_firma'],
            'soa_appartenenza_consorzio' => [self::OPTION_NUMBER, 'soa_appartenenza_consorzio'],
            'soa_nome_consorzio' => [self::TEXT, 'soa_nome_consorzio'],
            'soa_attestante' => [self::TEXT, 'soa_attestante'],
            'soa_ente_certificazione_nome' => [self::TEXT, 'soa_ente_certificazione_nome'],
            'soa_ente_certificazione_scadenza' => [self::DATE, 'soa_ente_certificazione_scadenza'],
        ];
    }
}
