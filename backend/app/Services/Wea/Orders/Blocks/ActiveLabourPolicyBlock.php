<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders\Blocks;

use App\Services\Wea\Orders\Blocks\Support\AttributeBlock;

/**
 * Block of `filter_service=8` (APL / PAL, 15 keys): legacy `buildSelectColumns` L1317-1332 (spec 0464).
 */
final class ActiveLabourPolicyBlock extends AttributeBlock
{
    protected function fields(): array
    {
        $keys = [
            'pal_visura_camerale',
            'pal_vincolo_parentela',
            'pal_doc_ric',
            'pal_did',
            'pal_c2',
            'pal_patto_gol',
            'pal_cv',
            'pal_accompagnamento_lavoro',
            'pal_modulo_orientamento',
            'pal_contratto',
            'pal_tirocinio',
            'pal_convenzione',
            'pal_pfi',
            'pal_registro_presenze',
            'pal_relazione_fine_tirocinio',
        ];

        return array_combine($keys, array_map(static fn (string $key): array => [self::FLAG_OR_ZERO, $key], $keys));
    }
}
