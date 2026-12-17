<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders\Blocks;

use App\Services\Wea\Orders\Blocks\Support\AttributeBlock;
use App\Services\Wea\Orders\Blocks\Support\LegacyOrderLabels;

/**
 * Block of `filter_service=2` (ISO, 23 keys): legacy `buildSelectColumns` L1256-1286 (spec 0464).
 */
final class IsoBlock extends AttributeBlock
{
    protected function fields(): array
    {
        return [
            'standard_iso' => [self::ISO_STANDARDS, 'standard'],
            'data_verifica' => [self::VERIFICATION_DATE, 'orderiso_verificas'],
            'stato_pagamento' => [self::PAYMENT_STATUS],
            'accordo_pagamento' => [self::PAYMENT_AGREEMENT],
            'insoluti' => [self::PAYMENT_UNPAID],
            'documento_triennio' => [self::FLAG_TRISTATE, 'documento_triennio'],
            'scopo' => [self::TEXT, 'scopo'],
            'scopo_annuale' => [self::TEXT, 'scopo_annuale'],
            'stato_certificato' => [self::LABEL, 'stato_certificato', LegacyOrderLabels::CERTIFICATE_STATE],
            'urgenza_emissione' => [self::TEXT, 'urgenza_emissione'],
            'data_urgenza_emissione' => [self::DATE, 'data_urgenza_emissione'],
            'settore' => [self::TEXT, 'settore'],
            'intervista_in_sede' => [self::LABEL, 'intervista_in_sede', LegacyOrderLabels::INTERVIEW_PLACE],
            'ore_lavorazione' => [self::NUMBER, 'ore_lavorazione'],
            'data_inizio_lavorazione' => [self::ASSIGNMENT_DATE],
            'data_fine_lavorazione' => [self::DATE, 'data_fine_lavorazione'],
            'ente_riferimento' => [self::TEXT, 'ente_riferimento'],
            'data_ultimo_audit' => [self::DATE, 'data_ultimo_audit'],
            'cons_prox_scad_audit' => [self::TEXT, 'cons_prox_scad_audit'],
            'note_consulente' => [self::TEXT, 'note_consulente'],
            'data_ultima_chiamata' => [self::DATE, 'data_ultima_chiamata'],
            'data_richiamo' => [self::DATE, 'data_richiamo'],
            'data_verifica_ufficiale' => [self::DATE, 'data_verifica_ufficiale'],
        ];
    }
}
