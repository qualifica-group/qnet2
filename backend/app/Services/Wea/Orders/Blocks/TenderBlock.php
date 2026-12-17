<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders\Blocks;

use App\Services\Wea\Orders\Blocks\Support\AttributeBlock;

/**
 * Block of `filter_service=12` (Gare, 26 keys): legacy `buildSelectColumns` L1333-1359, the `orderiso_gares` row (spec 0464). Attributes carry the `gare_` prefix.
 */
final class TenderBlock extends AttributeBlock
{
    protected function fields(): array
    {
        return [
            'protocollo' => [self::TEXT, 'gare_protocollo'],
            'data_inserimento' => [self::DATE, 'gare_data_inserimento'],
            'oggetto_gara' => [self::TEXT, 'gare_oggetto_gara'],
            'importo_gara' => [self::DECIMAL, 'gare_importo_gara'],
            'cig' => [self::TEXT, 'gare_cig'],
            'data_scadenza' => [self::DATE, 'gare_data_scadenza'],
            'ora_scadenza' => [self::TIME, 'gare_ora_scadenza'],
            'cat_classe_servizi' => [self::TEXT, 'gare_cat_classe_servizi'],
            'ente_appaltante' => [self::TEXT, 'gare_ente_appaltante'],
            'imponibile' => [self::DECIMAL, 'gare_imponibile'],
            'offerta_ribasso_percentuale' => [self::DECIMAL, 'gare_offerta_ribasso_percentuale'],
            'offerta_ribasso_importo' => [self::DECIMAL, 'gare_offerta_ribasso_importo'],
            'offerta' => [self::DECIMAL, 'gare_offerta'],
            'partecipazione' => [self::DECIMAL, 'gare_partecipazione'],
            'ausiliaria' => [self::TEXT, 'gare_ausiliaria'],
            'ausiliaria_importo' => [self::DECIMAL, 'gare_ausiliaria_importo'],
            'commerciale' => [self::USER_LEGACY_ID, 'gare_commerciale'],
            'commerciale_importo' => [self::DECIMAL, 'gare_commerciale_importo'],
            'segnalatore' => [self::USER_LEGACY_ID, 'gare_segnalatore'],
            'segnalatore_importo' => [self::DECIMAL, 'gare_segnalatore_importo'],
            'esito' => [self::OPTION_NUMBER, 'gare_esito'],
            'aggiudicataria' => [self::TEXT, 'gare_aggiudicataria'],
            'aggiudicataria_ribasso' => [self::DECIMAL, 'gare_aggiudicataria_ribasso'],
            'aggiudicataria_ribasso_percentuale' => [self::DECIMAL, 'gare_aggiudicataria_ribasso_percentuale'],
            'aggiudicataria_punti_ric_pt' => [self::DECIMAL, 'gare_aggiudicataria_punti_ric_pt'],
            'note_esito' => [self::TEXT, 'gare_note_esito'],
        ];
    }
}
