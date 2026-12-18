<?php

use App\Enums\QuoteLineType;
use App\Models\Opportunity;
use App\Models\PersonalData;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderCost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Integrations\Formalab\Models\FormalabLearnerCommission;

uses(RefreshDatabase::class);

/*
| Spec 0464, GET /api/wea/orders/{id}/students: replica of the legacy
| OrderController::students. The expected figures are worked out by hand from
| the three learners below (course of 100 hours, 0.85 EUR/h revenue, 1 EUR/h cost).
*/
const WOS_EDITION = 2030;

const WOS_LEGACY_ID = 16235;

const WOS_TAX_CODE = 'RSSNNA80A41F839X';

const WOS_STUDENT_KEYS = [
    'id', 'order_id', 'codice_fiscale', 'opportunity_id', 'cognome', 'nome', 'full_name', 'email', 'telefono',
    'data_iscrizione', 'ore_previste', 'ore_frequentate', 'ore_frequentate_decimali', 'ore_assenze',
    'ore_assenze_decimali', 'esito', 'corso_superato', 'agente_commerciale_id', 'partner_commerciale',
    'importo_oda', 'ricavo_h_reale', 'ricavo_h_considerate', 'ricavo_totale', 'notula_ref',
    'partner_pct_provvigione', 'partner_importo_provvigione',
];

const WOS_SUMMARY_KEYS = [
    'costo_discenti', 'costo_discenti_calcolato', 'costi_dipendenti', 'costi_attrezzature', 'costi_veicoli',
    'costi_spese', 'costi_prodotti', 'altri_costi', 'totale_costi', 'dettaglio_costi', 'ricavi_servizi',
    'ricavi_discenti', 'totale_ricavi_previsto', 'margine_previsto', 'utile_per_discente',
    'totale_provvigioni_partner', 'mol_qualifica', 'regione', 'num_discenti_totali', 'num_discenti_superati',
    'tariffa_costo_h', 'tariffa_ricavo_h',
];

const WOS_REGION_KEYS = [
    'importo_anticipo', 'importo_saldo', 'totale_ricevuto', 'differenza_vs_previsto', 'margine_reale', 'mol_qualifica_reale',
];

function wosLearner(int $id, string $lastName, string $name, string $taxCode, int $hours, int $minutes, ?bool $passed, array $extra = []): array
{
    return [
        'id' => $id, 'name' => $name, 'last_name' => $lastName, 'fiscalcode' => $taxCode,
        'email' => null, 'phone' => null,
        'ore_presenza' => $hours, 'minuti_presenza' => $minutes, 'ore_assenza' => 2, 'minuti_assenza' => 10,
        'corso_superato' => $passed, ...$extra,
    ];
}

function wosProduct(string $source, int $oldId, string $name): Product
{
    $product = Product::factory()->create(['name' => $name]);
    $product->forceFill(['old_source' => $source, 'old_id' => $oldId])->save();

    return $product;
}

function wosCost(WorkOrder $workOrder, Product $product, float $net, ?int $lineId, ?string $note = null, ?int $supplierId = null): void
{
    WorkOrderCost::factory()->create([
        'work_order_id' => $workOrder->id, 'product_id' => $product->id, 'quote_line_id' => $lineId,
        'quantity' => 1, 'unit_price' => $net, 'net_amount' => $net, 'total_amount' => $net,
        'additional_description' => $note, 'supplier_id' => $supplierId,
    ]);
}

/** The work order 16235 of the scenario: eligible, edition chosen, revenue lines, costs, Rossi's offer and notula. */
function wosWorkOrder(array $values = []): WorkOrder
{
    $classPayload = formalabClassPayload(WOS_EDITION, ['corso' => ['total_hours' => 100], 'discenti' => [
        wosLearner(31, 'Verdi', 'Zeno', 'VRDZNE90A01H501Z', 10, 0, null),
        wosLearner(32, 'Rossi', 'Anna', WOS_TAX_CODE, 30, 20, true, ['email' => 'anna@example.test', 'phone' => '333']),
        wosLearner(33, 'Bianchi', 'Luca', 'BNCLCU85B01F205K', 120, 50, false),
    ]]);

    formalabEnable();
    app()->instance('wos.catalog', formalabFakeApi([$classPayload]));
    formalabSync();

    $workOrder = formalabGolWorkOrder(['gol_corso' => WOS_EDITION, ...$values]);
    $workOrder->forceFill(['old_id' => WOS_LEGACY_ID])->save();

    $classLine = QuoteLine::query()->where('quote_id', $workOrder->quote_id)->sole();
    $classLine->forceFill(['line_type' => QuoteLineType::Revenue, 'quantity' => 100, 'unit_price' => 10])->save();
    $learnerLine = QuoteLine::factory()->create([
        'quote_id' => $workOrder->quote_id, 'product_id' => wosProduct('services', 1326, 'Learner revenue')->id,
        'line_type' => QuoteLineType::Revenue, 'quantity' => 100, 'unit_price' => 5,
    ]);

    $registry = Registry::factory()->create();
    PersonalData::factory()->individual()->for($registry, 'personable')->create(['tax_code' => WOS_TAX_CODE]);
    $partner = Referent::factory()->create(['name' => 'Partner X']);
    $partner->forceFill(['old_id' => 777])->save();
    $opportunity = Opportunity::factory()->create(['registry_id' => $registry->id]);
    $opportunity->forceFill(['old_id' => 555])->save();
    Quote::factory()->create(['opportunity_id' => $opportunity->id, 'commercial_partner_id' => $partner->id]);
    FormalabLearnerCommission::query()->create(['tax_code' => WOS_TAX_CODE, 'percentage' => 10, 'amount' => 50]);

    wosCost($workOrder, wosProduct('expense_reports', 8, 'Learners'), 130, $learnerLine->id, null, $registry->id);
    wosCost($workOrder, wosProduct('expense_reports', 5, 'Teacher'), 200, $classLine->id, 'Teacher note');
    wosCost($workOrder, wosProduct('user_levels', 3, 'Level'), 200, $classLine->id);
    wosCost($workOrder, wosProduct('expense_reports', 9, 'Partner commission'), 999, $classLine->id);

    return $workOrder;
}

function wosGet(int $id = WOS_LEGACY_ID): TestResponse
{
    [, $key] = createApiClientWithKey();

    return callWithToken('GET', "/api/wea/orders/{$id}/students", $key);
}

it('answers the legacy envelope with the legacy keys in the legacy order', function () {
    wosWorkOrder();

    $response = wosGet()->assertOk()->assertJsonPath('success', true)->assertJsonPath('message', 'OK');
    $data = $response->json('data');

    expect(array_keys($data))->toBe(['discenti', 'riepilogo_costi'])
        ->and($data['discenti'])->toHaveCount(3)
        ->and(array_keys($data['discenti'][0]))->toBe(WOS_STUDENT_KEYS)
        ->and(array_keys($data['riepilogo_costi']))->toBe(WOS_SUMMARY_KEYS)
        ->and(array_keys($data['riepilogo_costi']['regione']))->toBe(WOS_REGION_KEYS);
});

it('computes hours, outcome, amounts and partner data of each learner like the legacy', function () {
    wosWorkOrder();

    [$bianchi, $rossi, $verdi] = wosGet()->json('data.discenti');

    // Roster order: last name, then name
    expect([$bianchi['cognome'], $rossi['cognome'], $verdi['cognome']])->toBe(['Bianchi', 'Rossi', 'Verdi']);

    expect($rossi)->toMatchArray([
        'id' => 32, 'order_id' => WOS_LEGACY_ID, 'codice_fiscale' => WOS_TAX_CODE, 'opportunity_id' => 555,
        'full_name' => 'Rossi Anna', 'email' => 'anna@example.test', 'telefono' => '333', 'data_iscrizione' => '2026-03-02',
        'ore_previste' => 100, 'ore_frequentate' => '30h 20m', 'ore_assenze' => '2h 10m', 'ore_assenze_decimali' => 2.17,
        'esito' => 'superato', 'corso_superato' => true, 'agente_commerciale_id' => 777, 'partner_commerciale' => 'Partner X',
        'importo_oda' => 30.0, 'ricavo_h_reale' => 0.85, 'ricavo_h_considerate' => 30.25, 'ricavo_totale' => 25.71,
        'partner_pct_provvigione' => 10.0, 'partner_importo_provvigione' => 50.0,
        'notula_ref' => ['oda_id' => null, 'progressive' => null, 'stato' => 0, 'stato_text' => 'In attesa caricamento IBAN', 'importo' => 130.0],
    ])->and($rossi['ore_frequentate_decimali'])->toEqualWithDelta(30.33, 0.0001);

    // Over the course hours both cost and revenue stop at 100; a failed learner has no ODA amount
    expect($bianchi)->toMatchArray([
        'esito' => 'non_superato', 'corso_superato' => false, 'importo_oda' => null, 'ricavo_h_considerate' => 100.0,
        'ricavo_totale' => 85.0, 'opportunity_id' => null, 'agente_commerciale_id' => null, 'partner_commerciale' => null,
        'notula_ref' => null, 'partner_pct_provvigione' => null, 'partner_importo_provvigione' => null,
    ]);

    expect($verdi)->toMatchArray(['esito' => 'iscritto', 'corso_superato' => null, 'importo_oda' => null, 'ricavo_totale' => 8.5]);
});

it('summarizes costs, revenue, margin, commissions and the region like the legacy', function () {
    wosWorkOrder(['gol_importo_anticipo' => 300, 'gol_importo_saldo' => 200]);

    $summary = wosGet()->json('data.riepilogo_costi');

    expect($summary)->toMatchArray([
        'costo_discenti' => 130.0, 'costo_discenti_calcolato' => 30.0, 'costi_dipendenti' => 200.0, 'costi_attrezzature' => 0.0,
        'costi_veicoli' => 0.0, 'costi_spese' => 330.0, 'costi_prodotti' => 0.0, 'altri_costi' => 400.0, 'totale_costi' => 530.0,
        'ricavi_servizi' => 1000.0, 'ricavi_discenti' => 119.21, 'totale_ricavi_previsto' => 1119.21, 'margine_previsto' => 589.21,
        'utile_per_discente' => 589.21, 'totale_provvigioni_partner' => 58.92, 'mol_qualifica' => 530.29,
        'num_discenti_totali' => 3, 'num_discenti_superati' => 1, 'tariffa_costo_h' => 1, 'tariffa_ricavo_h' => 0.85,
        'regione' => [
            'importo_anticipo' => 300.0, 'importo_saldo' => 200.0, 'totale_ricevuto' => 500.0,
            'differenza_vs_previsto' => -619.21, 'margine_reale' => -30.0, 'mol_qualifica_reale' => -88.92,
        ],
        // Learner costs and partner commissions are not listed; employees come before expenses
        'dettaglio_costi' => [
            ['categoria' => 'Dipendenti', 'titolo' => 'Level', 'importo' => 200.0, 'note' => ''],
            ['categoria' => 'Spese', 'titolo' => 'Teacher', 'importo' => 200.0, 'note' => 'Teacher note'],
        ],
    ]);
});

it('leaves the region figures null until the region has paid', function () {
    wosWorkOrder();

    $region = wosGet()->json('data.riepilogo_costi.regione');

    expect($region)->toMatchArray([
        'importo_anticipo' => 0.0, 'importo_saldo' => 0.0, 'totale_ricevuto' => 0.0,
        'differenza_vs_previsto' => null, 'margine_reale' => null, 'mol_qualifica_reale' => null,
    ]);
});

it('answers empty lists for a work order without a Formalab edition', function () {
    formalabEnable();
    formalabFakeApi([]);
    $workOrder = formalabGolWorkOrder();
    $workOrder->forceFill(['old_id' => WOS_LEGACY_ID])->save();

    wosGet()->assertOk()->assertExactJson(['success' => true, 'message' => 'OK', 'data' => ['discenti' => [], 'riepilogo_costi' => null]]);
});

it('answers empty lists when the work order category is not linked to Formalab', function () {
    formalabEnable();
    formalabFakeApi([]);
    $workOrder = formalabGolWorkOrder(['gol_corso' => WOS_EDITION], linkCategory: false);
    $workOrder->forceFill(['old_id' => WOS_LEGACY_ID])->save();

    expect(wosGet()->assertOk()->json('data'))->toBe(['discenti' => [], 'riepilogo_costi' => null]);
});

it('answers empty lists when Formalab has no such class', function () {
    wosWorkOrder();
    app('wos.catalog')['classes'] = [];

    expect(wosGet()->assertOk()->json('data'))->toBe(['discenti' => [], 'riepilogo_costi' => null]);
});

it('answers 404 for a legacy number no work order carries', function () {
    wosWorkOrder();

    wosGet(999999)->assertNotFound()->assertJsonPath('success', false);
});

it('does not take a qnet-2 id for the legacy number', function () {
    $workOrder = wosWorkOrder();

    wosGet($workOrder->id)->assertNotFound();
});

it('reads a work order by its qnet-2 id too, with the legacy number in order_id', function () {
    $workOrder = wosWorkOrder();
    [, $key] = createApiClientWithKey();

    $data = callWithToken('GET', "/api/wea/orders/by-qnet2/{$workOrder->id}/students", $key)->assertOk()->json('data');

    expect($data['discenti'])->toHaveCount(3)
        ->and($data['discenti'][0]['order_id'])->toBe(WOS_LEGACY_ID)
        ->and($data)->toBe(wosGet()->json('data'));
});

it('reads a work order born in qnet-2 by its qnet-2 id, with order_id null', function () {
    $workOrder = wosWorkOrder();
    $workOrder->forceFill(['old_id' => null])->save();
    [, $key] = createApiClientWithKey();

    $data = callWithToken('GET', "/api/wea/orders/by-qnet2/{$workOrder->id}/students", $key)->assertOk()->json('data');

    expect(collect($data['discenti'])->pluck('order_id')->unique()->all())->toBe([null]);
    callWithToken('GET', '/api/wea/orders/by-qnet2/999999/students', $key)->assertNotFound()->assertJsonPath('success', false);
});

it('answers 403 to a token that is not an API client key', function () {
    wosWorkOrder();
    $token = User::factory()->create()->createToken('app')->plainTextToken;

    callWithToken('GET', '/api/wea/orders/'.WOS_LEGACY_ID.'/students', $token)->assertForbidden();
});

it('reads the class from Formalab once per request', function () {
    wosWorkOrder();
    $classReads = static fn (): int => Http::recorded(fn ($request): bool => str_ends_with($request->url(), '/api/classi/'.WOS_EDITION))->count();
    $before = $classReads();

    wosGet()->assertOk();

    expect($classReads() - $before)->toBe(1);
});

it('picks the oldest opportunity with an offer as the learner opportunity, in legacy numbering', function () {
    wosWorkOrder();
    $registryId = PersonalData::query()->where('tax_code', WOS_TAX_CODE)->value('personable_id');

    $withoutOffer = Opportunity::factory()->create(['registry_id' => $registryId]);
    $withoutOffer->forceFill(['old_id' => 111])->save();
    $later = Opportunity::factory()->create(['registry_id' => $registryId]);
    $later->forceFill(['old_id' => 999])->save();
    Quote::factory()->create(['opportunity_id' => $later->id]);

    $rossi = collect(wosGet()->json('data.discenti'))->firstWhere('codice_fiscale', WOS_TAX_CODE);

    expect($rossi['opportunity_id'])->toBe(555);
});

it('gives no legacy opportunity for a record born in qnet-2', function () {
    wosWorkOrder();
    Opportunity::query()->where('old_id', 555)->update(['old_id' => null]);

    $rossi = collect(wosGet()->json('data.discenti'))->firstWhere('codice_fiscale', WOS_TAX_CODE);

    expect($rossi['opportunity_id'])->toBeNull();
});
