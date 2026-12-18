<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders\Blocks;

use App\Services\Wea\Orders\Blocks\Support\AttributeBlock;

/**
 * Block of `filter_service=7` (Ricerca e selezione, 9 keys): legacy `buildSelectColumns` L1307-1316 (spec 0464).
 */
final class RecruitmentBlock extends AttributeBlock
{
    protected function fields(): array
    {
        return [
            'res_inizio_lavorazione' => [self::DATE, 'res_inizio_lavorazione'],
            'res_fine_lavorazione' => [self::DATE, 'res_fine_lavorazione'],
            'res_numero_risorse' => [self::NUMBER, 'res_numero_risorse'],
            'res_profilo_risorse' => [self::TEXT, 'res_profilo_risorse'],
            'res_requisiti_profilo' => [self::TEXT, 'res_requisiti_profilo'],
            'res_ultima_chiamata' => [self::DATE, 'res_ultima_chiamata'],
            'res_richiamo' => [self::DATE, 'res_richiamo'],
            'res_variazione_ricerca' => [self::TEXT, 'res_variazione_ricerca'],
            'res_candidati_selezionati' => [self::TEXT, 'res_candidati_selezionati'],
        ];
    }
}
