<?php

use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\QuoteLine;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderLinePayment;
use App\Models\WorkOrderPaymentStatus;
use App\Services\Wea\Orders\Blocks\ActiveLabourPolicyBlock;
use App\Services\Wea\Orders\Blocks\GdprBlock;
use App\Services\Wea\Orders\Blocks\IsoBlock;
use App\Services\Wea\Orders\Blocks\PartnershipSiteBlock;
use App\Services\Wea\Orders\Blocks\RecruitmentBlock;
use App\Services\Wea\Orders\Blocks\ServiceBlock;
use App\Services\Wea\Orders\Blocks\ServiceBlocks;
use App\Services\Wea\Orders\Blocks\SoaBlock;
use App\Services\Wea\Orders\Blocks\TenderBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * Spec 0464, D-3/D-9: the service blocks of `GET /api/wea/orders?filter_service=X`
 * (legacy `OrderController::buildSelectColumns`), tested on the blocks themselves.
 */
function blocksOrder(array $values = [], array $columns = []): WorkOrder
{
    $workOrder = WorkOrder::factory()->create();
    $workOrder->forceFill(['attribute_values' => $values === [] ? null : $values, ...$columns])->save();

    return $workOrder->fresh();
}

function blocksRows(string $block, WorkOrder ...$workOrders): array
{
    return app($block)->rows(collect($workOrders), []);
}

function blocksRow(string $block, WorkOrder $workOrder): array
{
    return blocksRows($block, $workOrder)[$workOrder->id];
}

function blocksPaymentLine(WorkOrder $workOrder, ?int $statusCode, ?string $agreement = null, bool $unpaid = false): WorkOrderLinePayment
{
    $statusId = null;

    if ($statusCode !== null) {
        $statusId = DB::table('work_order_payment_statuses')->where('old_id', $statusCode)->value('id');

        if ($statusId === null) {
            $statusId = WorkOrderPaymentStatus::factory()->create()->id;
            DB::table('work_order_payment_statuses')->where('id', $statusId)->update(['old_id' => $statusCode]);
        }
    }

    return WorkOrderLinePayment::factory()->create([
        'work_order_id' => $workOrder->id,
        'quote_line_id' => QuoteLine::factory()->create(['quote_id' => $workOrder->quote_id])->id,
        'work_order_payment_status_id' => $statusId,
        'payment_agreement' => $agreement,
        'has_unpaid' => $unpaid,
    ]);
}

const BLOCK_KEYS = [
    IsoBlock::class => ['standard_iso', 'data_verifica', 'stato_pagamento', 'accordo_pagamento', 'insoluti', 'documento_triennio', 'scopo', 'scopo_annuale', 'stato_certificato', 'urgenza_emissione', 'data_urgenza_emissione', 'settore', 'intervista_in_sede', 'ore_lavorazione', 'data_inizio_lavorazione', 'data_fine_lavorazione', 'ente_riferimento', 'data_ultimo_audit', 'cons_prox_scad_audit', 'note_consulente', 'data_ultima_chiamata', 'data_richiamo', 'data_verifica_ufficiale'],
    SoaBlock::class => ['stato_pagamento', 'soa_ultima_chiamata', 'soa_inizio_lavorazione', 'soa_fine_lavorazione', 'soa_invio_contratto', 'soa_aggiorna_settimanale', 'soa_data_firma', 'soa_appartenenza_consorzio', 'soa_nome_consorzio', 'soa_attestante', 'soa_ente_certificazione_nome', 'soa_ente_certificazione_scadenza'],
    GdprBlock::class => ['stato_pagamento', 'accordo_pagamento', 'insoluti', 'gdpr_ultima_chiamata', 'gdpr_richiamo'],
    RecruitmentBlock::class => ['res_inizio_lavorazione', 'res_fine_lavorazione', 'res_numero_risorse', 'res_profilo_risorse', 'res_requisiti_profilo', 'res_ultima_chiamata', 'res_richiamo', 'res_variazione_ricerca', 'res_candidati_selezionati'],
    ActiveLabourPolicyBlock::class => ['pal_visura_camerale', 'pal_vincolo_parentela', 'pal_doc_ric', 'pal_did', 'pal_c2', 'pal_patto_gol', 'pal_cv', 'pal_accompagnamento_lavoro', 'pal_modulo_orientamento', 'pal_contratto', 'pal_tirocinio', 'pal_convenzione', 'pal_pfi', 'pal_registro_presenze', 'pal_relazione_fine_tirocinio'],
    TenderBlock::class => ['protocollo', 'data_inserimento', 'oggetto_gara', 'importo_gara', 'cig', 'data_scadenza', 'ora_scadenza', 'cat_classe_servizi', 'ente_appaltante', 'imponibile', 'offerta_ribasso_percentuale', 'offerta_ribasso_importo', 'offerta', 'partecipazione', 'ausiliaria', 'ausiliaria_importo', 'commerciale', 'commerciale_importo', 'segnalatore', 'segnalatore_importo', 'esito', 'aggiudicataria', 'aggiudicataria_ribasso', 'aggiudicataria_ribasso_percentuale', 'aggiudicataria_punti_ric_pt', 'note_esito'],
    PartnershipSiteBlock::class => ['ps_data_prevista_fine', 'ps_stato_avanzamento_lavorazione', 'ps_sede_operativa', 'ps_societa_da_accreditare', 'ps_numero_di_sede'],
];

it('has the legacy keys, in legacy order, for every service', function (string $block, array $keys): void {
    expect(array_keys(blocksRow($block, blocksOrder())))->toBe($keys);
})->with(fn () => collect(BLOCK_KEYS)->map(fn (array $keys, string $block): array => [$block, $keys])->all());

it('counts the keys the legacy adds per service', function (): void {
    expect(array_values(array_map('count', BLOCK_KEYS)))->toBe([23, 12, 5, 9, 15, 26, 5]);
});

it('registers every block under its filter_service code', function (int $code, string $block): void {
    expect(ServiceBlocks::for($code))->toBeInstanceOf($block)->toBeInstanceOf(ServiceBlock::class);
})->with([[2, IsoBlock::class], [3, SoaBlock::class], [6, GdprBlock::class], [7, RecruitmentBlock::class], [8, ActiveLabourPolicyBlock::class], [12, TenderBlock::class], [13, PartnershipSiteBlock::class]]);

it('gives the empty values the legacy gives for a commessa without data', function (): void {
    $empty = fn (string $block): array => blocksRow($block, blocksOrder());

    expect($empty(IsoBlock::class))->toBe([
        'standard_iso' => null, 'data_verifica' => null, 'stato_pagamento' => '', 'accordo_pagamento' => null,
        'insoluti' => 'No', 'documento_triennio' => null, 'scopo' => null, 'scopo_annuale' => null,
        'stato_certificato' => '', 'urgenza_emissione' => null, 'data_urgenza_emissione' => null, 'settore' => null,
        'intervista_in_sede' => '', 'ore_lavorazione' => null, 'data_inizio_lavorazione' => null,
        'data_fine_lavorazione' => null, 'ente_riferimento' => null, 'data_ultimo_audit' => null,
        'cons_prox_scad_audit' => null, 'note_consulente' => null, 'data_ultima_chiamata' => null,
        'data_richiamo' => null, 'data_verifica_ufficiale' => null,
    ]);
    expect($empty(GdprBlock::class))->toBe([
        'stato_pagamento' => '', 'accordo_pagamento' => null, 'insoluti' => 'No',
        'gdpr_ultima_chiamata' => null, 'gdpr_richiamo' => null,
    ]);
    expect(array_filter($empty(SoaBlock::class), fn ($v, $k) => $k === 'stato_pagamento' ? $v !== '' : $v !== null, ARRAY_FILTER_USE_BOTH))->toBe([]);
    expect(array_filter($empty(RecruitmentBlock::class), fn ($v) => $v !== null))->toBe([]);
    expect(array_values(array_unique($empty(ActiveLabourPolicyBlock::class))))->toBe([0]);
    expect(array_filter($empty(TenderBlock::class), fn ($v) => $v !== null))->toBe([]);
    expect($empty(PartnershipSiteBlock::class))->toBe([
        'ps_data_prevista_fine' => null, 'ps_stato_avanzamento_lavorazione' => null, 'ps_sede_operativa' => null,
        'ps_societa_da_accreditare' => '', 'ps_numero_di_sede' => null,
    ]);
});

it('decodes the payment status into the legacy label', function (int $code, string $label): void {
    $workOrder = blocksOrder();
    blocksPaymentLine($workOrder, $code);

    expect(blocksRow(IsoBlock::class, $workOrder)['stato_pagamento'])->toBe($label)
        ->and(blocksRow(SoaBlock::class, $workOrder)['stato_pagamento'])->toBe($label)
        ->and(blocksRow(GdprBlock::class, $workOrder)['stato_pagamento'])->toBe($label);
})->with([
    [1, 'Verde ( Omaggio )'], [2, 'Verde ( Omaggio si può consegnare )'], [3, 'Verde ( Saldato si può consegnare )'],
    [4, 'Giallo ( Iniziare la lavorazione )'], [5, 'Arancione ( Pagato solo acconto )'],
    [6, 'Blu ( Accordi sul pagamento si può consegnare )'], [7, 'Giallo Rosso ( Insoluto anno precedente )'],
    [8, 'Giallo Rosso ( Insoluto altro standard )'], [9, 'Rosso ( Insoluto )'], [10, 'Arancione ( Saldo dell acconto )'],
]);

it('takes the first status set, the first agreement and any unpaid line', function (): void {
    $workOrder = blocksOrder();
    blocksPaymentLine($workOrder, null, null, false);
    blocksPaymentLine($workOrder, 9, 'In 3 rate', true);
    blocksPaymentLine($workOrder, 3, 'Altro');

    expect(blocksRow(GdprBlock::class, $workOrder))->toMatchArray([
        'stato_pagamento' => 'Rosso ( Insoluto )', 'accordo_pagamento' => 'In 3 rate', 'insoluti' => 'Si',
    ]);
});

it('decodes the certificate state and the interview place', function (string $value, string $label): void {
    $row = blocksRow(IsoBlock::class, blocksOrder(['stato_certificato' => $value, 'intervista_in_sede' => $value === '1' ? '1' : '0']));

    expect($row['stato_certificato'])->toBe($label)
        ->and($row['intervista_in_sede'])->toBe($value === '1' ? 'On Site' : 'Off Site');
})->with([
    ['1', 'Prima Emissione'], ['2', 'I Sorveglianza'], ['3', 'II Sorveglianza'], ['4', 'III Sorveglianza'],
    ['5', 'IV Sorveglianza'], ['6', 'V Sorveglianza'], ['7', 'Ricertificazione'],
]);

it('writes the ISO values the way the legacy columns come out', function (): void {
    $standard = Attribute::factory()->create(['code' => 'standard', 'type' => 'enum']);

    foreach (['1' => 'Iso9001', '2' => 'Iso 14004', '8' => 'UNI/PdR 125:2022'] as $value => $label) {
        AttributeOption::factory()->create(['attribute_id' => $standard->id, 'value' => (string) $value, 'label' => $label]);
    }

    $row = blocksRow(IsoBlock::class, blocksOrder([
        'standard' => ['8', '1', '1', '99'],
        'orderiso_verificas' => ['rows' => [
            ['attivo' => false, 'data_verifica' => '2026-01-10'],
            ['attivo' => true, 'data_verifica' => '2026-03-05'],
        ]],
        'scopo' => 'Costruzioni', 'ore_lavorazione' => 12, 'data_fine_lavorazione' => '2026-12-06',
        'data_verifica_ufficiale' => '2026-07-22', 'urgenza_emissione' => 'Entro dicembre',
    ], ['assignment_date' => '2026-11-06']));

    expect($row)->toMatchArray([
        'standard_iso' => 'Iso9001, UNI/PdR 125:2022', 'data_verifica' => '2026-03-05', 'scopo' => 'Costruzioni',
        'ore_lavorazione' => 12, 'data_inizio_lavorazione' => '2026-11-06', 'data_fine_lavorazione' => '2026-12-06',
        'data_verifica_ufficiale' => '2026-07-22', 'urgenza_emissione' => 'Entro dicembre',
    ]);
});

it('takes the first inspection when none is active, and null when it has no date', function (): void {
    $first = blocksRow(IsoBlock::class, blocksOrder(['orderiso_verificas' => ['rows' => [
        ['attivo' => false, 'data_verifica' => '2026-01-10'], ['attivo' => false, 'data_verifica' => '2026-02-10'],
    ]]]));
    $undated = blocksRow(IsoBlock::class, blocksOrder(['orderiso_verificas' => ['rows' => [['attivo' => true, 'data_verifica' => null]]]]));

    expect($first['data_verifica'])->toBe('2026-01-10')->and($undated['data_verifica'])->toBeNull();
});

it('answers a legacy field under the code of the field that replaced it', function (): void {
    $current = Attribute::factory()->create(['code' => 'iso_scope', 'type' => 'textarea']);
    Attribute::factory()->create(['code' => 'scopo', 'type' => 'textarea', 'current_attribute_id' => $current->id]);

    expect(blocksRow(IsoBlock::class, blocksOrder(['iso_scope' => 'Nuovo scopo']))['scopo'])->toBe('Nuovo scopo')
        ->and(blocksRow(IsoBlock::class, blocksOrder(['scopo' => 'Vecchio scopo']))['scopo'])->toBe('Vecchio scopo');
});

it('writes the SOA values: flags as 1 or null, dates Y-m-d, consortium as a number', function (): void {
    $row = blocksRow(SoaBlock::class, blocksOrder([
        'soa_invio_contratto' => true, 'soa_aggiorna_settimanale' => false, 'soa_data_firma' => '2026-05-04',
        'soa_appartenenza_consorzio' => '1', 'soa_nome_consorzio' => 'Consorzio Leonardo', 'soa_attestante' => 'SOATECH',
        'soa_ente_certificazione_nome' => 'OTC', 'soa_ente_certificazione_scadenza' => '2027-07-05',
    ]));

    expect($row)->toMatchArray([
        'soa_invio_contratto' => 1, 'soa_aggiorna_settimanale' => null, 'soa_data_firma' => '2026-05-04',
        'soa_appartenenza_consorzio' => 1, 'soa_nome_consorzio' => 'Consorzio Leonardo', 'soa_attestante' => 'SOATECH',
        'soa_ente_certificazione_nome' => 'OTC', 'soa_ente_certificazione_scadenza' => '2027-07-05',
    ])->and(blocksRow(SoaBlock::class, blocksOrder(['soa_appartenenza_consorzio' => '0']))['soa_appartenenza_consorzio'])->toBe(0);
});

it('writes the GDPR and R&S values', function (): void {
    expect(blocksRow(GdprBlock::class, blocksOrder(['gdpr_ultima_chiamata' => '2026-02-03', 'gdpr_richiamo' => '2026-02-10'])))
        ->toMatchArray(['gdpr_ultima_chiamata' => '2026-02-03', 'gdpr_richiamo' => '2026-02-10']);

    expect(blocksRow(RecruitmentBlock::class, blocksOrder([
        'res_inizio_lavorazione' => '2025-06-28', 'res_numero_risorse' => 2, 'res_profilo_risorse' => 'Impiegato contabile',
        'res_candidati_selezionati' => 'Mario Rossi',
    ])))->toMatchArray([
        'res_inizio_lavorazione' => '2025-06-28', 'res_numero_risorse' => 2, 'res_profilo_risorse' => 'Impiegato contabile',
        'res_candidati_selezionati' => 'Mario Rossi', 'res_fine_lavorazione' => null,
    ]);
});

it('writes the PAL flags as 1 or 0', function (): void {
    $row = blocksRow(ActiveLabourPolicyBlock::class, blocksOrder(['pal_cv' => true, 'pal_did' => false, 'pal_pfi' => true]));

    expect($row['pal_cv'])->toBe(1)->and($row['pal_pfi'])->toBe(1)->and($row['pal_did'])->toBe(0)->and($row['pal_c2'])->toBe(0);
});

it('writes the Gare values: DECIMAL as 2-digit strings, time with seconds, users as legacy ids', function (): void {
    $legacyUser = User::factory()->create();
    $legacyUser->forceFill(['old_id' => 77])->save();
    $nativeUser = User::factory()->create();

    $row = blocksRow(TenderBlock::class, blocksOrder([
        'gare_protocollo' => 'P-1', 'gare_data_inserimento' => '2026-06-12', 'gare_importo_gara' => 527150.25,
        'gare_cig' => 'BCC0A780F2', 'gare_data_scadenza' => '2026-09-08', 'gare_ora_scadenza' => '18:00',
        'gare_imponibile' => 0, 'gare_offerta_ribasso_percentuale' => 11.8, 'gare_ausiliaria_importo' => 110,
        'gare_commerciale' => $legacyUser->id, 'gare_segnalatore' => $nativeUser->id, 'gare_esito' => '12',
        'gare_aggiudicataria_punti_ric_pt' => 64, 'gare_note_esito' => 'Vinta',
    ]));

    expect($row)->toMatchArray([
        'protocollo' => 'P-1', 'data_inserimento' => '2026-06-12', 'importo_gara' => '527150.25', 'cig' => 'BCC0A780F2',
        'data_scadenza' => '2026-09-08', 'ora_scadenza' => '18:00:00', 'imponibile' => '0.00',
        'offerta_ribasso_percentuale' => '11.80', 'ausiliaria_importo' => '110.00', 'commerciale' => 77,
        'segnalatore' => null, 'esito' => 12, 'aggiudicataria_punti_ric_pt' => '64.00', 'note_esito' => 'Vinta',
    ]);
});

it('writes the partnership values', function (): void {
    expect(blocksRow(PartnershipSiteBlock::class, blocksOrder([
        'ps_stato_avanzamento_lavorazione' => '31', 'ps_sede_operativa' => 'Via Roma 1', 'ps_societa_da_accreditare' => 'Qualifica Group',
        'ps_numero_di_sede' => '0934 59343', 'ps_data_prevista_fine' => '2027-01-31',
    ])))->toBe([
        'ps_data_prevista_fine' => '2027-01-31', 'ps_stato_avanzamento_lavorazione' => 31, 'ps_sede_operativa' => 'Via Roma 1',
        'ps_societa_da_accreditare' => 'Qualifica Group', 'ps_numero_di_sede' => '0934 59343',
    ]);
});

it('answers every commessa of the page, keyed by its id', function (): void {
    $a = blocksOrder(['scopo' => 'A']);
    $b = blocksOrder(['scopo' => 'B']);

    $rows = blocksRows(IsoBlock::class, $a, $b);

    expect(array_keys($rows))->toBe([$a->id, $b->id])
        ->and($rows[$a->id]['scopo'])->toBe('A')
        ->and($rows[$b->id]['scopo'])->toBe('B');
});

it('loads the page with the same number of queries whatever its size', function (string $block): void {
    $count = function (int $size) use ($block): int {
        $orders = collect(range(1, $size))->map(function () {
            $order = blocksOrder(['gare_commerciale' => 1, 'standard' => ['1']]);
            blocksPaymentLine($order, 4);

            return $order;
        });

        DB::flushQueryLog();
        DB::enableQueryLog();
        app($block)->rows($orders, []);
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $queries;
    };

    expect($count(5))->toBe($count(1));
})->with([IsoBlock::class, SoaBlock::class, GdprBlock::class, TenderBlock::class]);
