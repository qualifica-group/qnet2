<?php

use App\Migrations\Sources\ProductsSource;
use App\Models\Product;
use App\Models\QuoteLine;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Integrations\Formalab\Models\FormalabClass;
use Integrations\Formalab\Models\FormalabWorkOrderLink;

uses(RefreshDatabase::class);

// The 31 keys `filter_service=16` adds after the 50 common keys, in the legacy order (spec 0464, AC-003).
const WEA_TRAINING_BLOCK_KEYS = [
    'edition_id', 'importo_anticipo', 'importo_saldo', 'euro_residuo_effettivo', 'numero_discenti', 'euro_ora_docenti',
    'codice', 'classe_title', 'start_dt', 'end_dt', 'total_hours', 'data_esame', 'anticipo_id_richiesta',
    'anticipo_data_richiesta', 'anticipo_euro_da_decreto', 'saldo_id_richiesta', 'saldo_data_richiesta',
    'saldo_euro_da_decreto', 'totale_ricevuto_regione', 'stato_classe', 'stato_corso', 'anticipo_data_accredito',
    'anticipo_num_decreto_data', 'saldo_data_accredito', 'saldo_num_decreto_data', 'totale_atteso', 'totale_ricavi',
    'totale_costi', 'mol_effettivo', 'gia_incassato', 'da_incassare',
];

/**
 * A migrated commessa selling a product of the legacy service 16 (Formazione), with the `gol_*` attributes.
 *
 * @param  array<string, mixed>  $attributes
 */
function weaTrainingOrder(int $oldId, array $attributes = []): WorkOrder
{
    $order = WorkOrder::factory()->create(['start_date' => '2026-03-05']);
    $order->forceFill(['old_id' => $oldId, 'attribute_values' => $attributes ?: null])->save();

    $product = Product::factory()->create();
    $product->forceFill(['old_source' => ProductsSource::OLD_SOURCE, 'old_id' => $product->id, 'legacy_service_code' => 16])->save();
    $line = QuoteLine::factory()->create(['quote_id' => $order->quote_id, 'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 1000, 'net_amount' => 1000, 'total_amount' => 1000]);
    $order->quoteLines()->attach($line->id);

    return $order->refresh();
}

function weaTrainingClass(int $editionId, array $attributes = []): FormalabClass
{
    return FormalabClass::query()->create([
        'id' => $editionId, 'edition_id' => $editionId, 'code' => 'CL-'.$editionId, 'title' => 'Course '.$editionId, 'label' => 'CL-'.$editionId.' - Course '.$editionId,
        'payload_hash' => 'hash-'.$editionId, 'status' => 'Chiusa', 'course_status' => 'In corso', 'start_date' => '2026-09-14', 'end_date' => '2026-12-13',
        'total_hours' => 100, 'exam_date' => '2026-12-20', 'advance_decree' => 'D1 del 2026-10-01', 'advance_credited_at' => '2026-10-05',
        ...$attributes,
    ]);
}

/** @return array<string, mixed> */
function weaTrainingItem(string $key): array
{
    return callWithToken('GET', '/api/wea/orders?filter_service=16', $key)->assertOk()->json('items.0');
}

beforeEach(function () {
    [, $this->key] = createApiClientWithKey();
});

// AC-003
it('adds the 31 formation keys after the common ones, empty when the commessa has no course', function () {
    weaTrainingOrder(5000);

    $item = weaTrainingItem($this->key);
    $keys = array_keys($item);

    expect(array_slice($keys, 50, 31))->toBe(WEA_TRAINING_BLOCK_KEYS)
        ->and(array_slice($keys, 81))->toBe(['stato_pagamento', 'link', 'qnet2_id', 'codice_commessa', 'origine', 'customer_qnet2_id', 'contratto_qnet2_id', 'updated_at'])
        ->and($item['edition_id'])->toBeNull()
        ->and($item['codice'])->toBeNull()
        ->and($item['importo_anticipo'])->toBeNull()
        ->and($item['totale_atteso'])->toBe(0)
        ->and($item['gia_incassato'])->toBe('0.00')
        ->and($item['da_incassare'])->toBe('0.00')
        ->and($item['totale_ricavi'])->toBe($item['ricavi_stimati'])
        ->and($item['totale_costi'])->toBe($item['costi_stimati'])
        ->and($item['mol_effettivo'])->toBe($item['mol_stimato']);
});

// AC-003
it('reads the formation columns from the gol attributes and the class of the edition', function () {
    weaTrainingClass(2473);
    weaTrainingOrder(5000, [
        'gol_corso' => 2473, 'gol_importo_anticipo' => 48699, 'gol_importo_saldo' => 4052.4, 'gol_num_discenti' => 12,
        'gol_euro_ora_docenti' => 35.5, 'gol_anticipo_id_richiesta' => 'R-1', 'gol_anticipo_data_richiesta' => '2026-10-02',
        'gol_anticipo_euro_da_decreto' => 33848.08, 'gol_totale_ricevuto_regione' => 9685.26, 'gol_euro_residuo_effettivo' => 100,
    ]);

    $item = weaTrainingItem($this->key);

    expect($item['edition_id'])->toBe(2473)
        ->and($item['codice'])->toBe('CL-2473')
        ->and($item['classe_title'])->toBe('Course 2473')
        ->and($item['start_dt'])->toBe('2026-09-14')
        ->and($item['end_dt'])->toBe('2026-12-13')
        ->and($item['data_esame'])->toBe('2026-12-20')
        ->and($item['total_hours'])->toBe(100)
        ->and($item['stato_classe'])->toBe('Chiusa')
        ->and($item['stato_corso'])->toBe('In corso')
        ->and($item['anticipo_num_decreto_data'])->toBe('D1 del 2026-10-01')
        ->and($item['anticipo_data_accredito'])->toBe('2026-10-05')
        ->and($item['importo_anticipo'])->toBe('48699')
        ->and($item['importo_saldo'])->toBe('4052.40')
        ->and($item['numero_discenti'])->toBe('12')
        ->and($item['euro_ora_docenti'])->toBe(35.5)
        ->and($item['anticipo_id_richiesta'])->toBe('R-1')
        ->and($item['anticipo_data_richiesta'])->toBe('2026-10-02')
        ->and($item['anticipo_euro_da_decreto'])->toBe('33848.08')
        ->and($item['totale_ricevuto_regione'])->toBe('9685.26')
        ->and($item['euro_residuo_effettivo'])->toBe('100')
        ->and($item['totale_atteso'])->toBe(9785.26)
        ->and($item['gia_incassato'])->toBe('52751.40')
        ->and($item['da_incassare'])->toBe('-52751.40')
        ->and($item['totale_ricavi'])->toBe('1000.000000000');
});

// AC-003
it('takes the edition from the Formalab link when the attribute is empty, and the dates from the attributes when the class is not mirrored', function () {
    $order = weaTrainingOrder(5000, ['gol_data_inizio_corso' => '2026-01-10', 'gol_stato_corso' => 'In partenza']);
    FormalabWorkOrderLink::query()->create(['work_order_id' => $order->id, 'edition_id' => 777]);

    $item = weaTrainingItem($this->key);

    expect($item['edition_id'])->toBe(777)
        ->and($item['codice'])->toBeNull()
        ->and($item['start_dt'])->toBe('2026-01-10')
        ->and($item['stato_corso'])->toBe('In partenza');
});

// D-10
it('answers the formation block only to filter_service=16, the other lists carry the common and the WeA keys', function () {
    weaTrainingOrder(5000);

    $other = callWithToken('GET', '/api/wea/orders', $this->key)->assertOk()->json('items.0');

    expect(array_keys($other))->not->toContain('edition_id')
        ->and(array_keys($other))->toBe(WEA_ORDER_KEYS);
});

// AC-004
it('counts the commesse of the service once and answers 200 on a page with no commessa', function () {
    weaTrainingOrder(5000);
    weaTrainingOrder(5001);

    $response = callWithToken('GET', '/api/wea/orders?filter_service=16&per_page=1&page=2', $this->key)->assertOk();

    expect($response->json('pagination'))->toBe(['total' => 2, 'offset' => 1, 'limit' => 1, 'total_pages' => 2])
        ->and($response->json('items.0.id'))->toBe(5000)
        ->and(callWithToken('GET', '/api/wea/orders?filter_service=17', $this->key)->json('items'))->toBe([]);
});
