<?php

use App\Enums\WorkOrderType;
use App\Migrations\Sources\ProductsSource;
use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Models\Product;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Spec 0464, D-17: the seven keys WeA reads on every commessa, whatever its `filter_service`.
 */
const WEA_EXTRA_KEYS = ['totale_ricavi', 'totale_costi', 'mol_effettivo', 'gia_incassato', 'da_incassare', 'stato_pagamento', 'link'];

/** A legacy commessa of the service code: one consultancy line of 300, 100 collected on its invoice, status "Rosso". */
function extraKeysOrder(int $oldId, int $serviceCode, array $attributes = []): WorkOrder
{
    $order = weaOrdOrder($oldId, $attributes);
    $product = Product::factory()->create(['product_typology_id' => weaOrdTypology('consultancy')->id]);
    $product->forceFill(['old_source' => ProductsSource::OLD_SOURCE, 'old_id' => $product->id, 'legacy_service_code' => $serviceCode])->save();
    weaOrdLine($order, 'consultancy', 2, 150, $product);
    $invoice = Invoice::factory()->create(['work_order_id' => $order->id, 'net_amount' => 300]);
    InvoiceInstallment::factory()->create(['invoice_id' => $invoice->id, 'collected_amount' => 100]);
    blocksPaymentLine($order, 9);

    return $order;
}

beforeEach(function () {
    [, $this->key] = createApiClientWithKey();
    config(['app.frontend_url' => 'https://qnet.example.test/']);
});

it('adds the money, the payment status and the link to a service whose legacy block lacks them', function () {
    $order = extraKeysOrder(5000, 7);

    $item = weaOrdGet($this->key, ['filter_service' => 7])->assertOk()->json('items.0');
    $keys = array_keys($item);

    expect(array_slice($keys, 59, 7))->toBe(WEA_EXTRA_KEYS)
        ->and($item['totale_ricavi'])->toBe($item['ricavi_stimati'])
        ->and($item['totale_costi'])->toBe($item['costi_stimati'])
        ->and($item['mol_effettivo'])->toBe($item['mol_stimato'])
        ->and($item['gia_incassato'])->toBe('100.00')
        ->and($item['da_incassare'])->toBe('200.00')
        ->and($item['stato_pagamento'])->toBe('Rosso ( Insoluto )')
        ->and($item['link'])->toBe("https://qnet.example.test/work-orders/{$order->id}");
});

it('keeps stato_pagamento where the ISO block has it and appends only the missing keys', function () {
    extraKeysOrder(5000, 2);

    $item = weaOrdGet($this->key, ['filter_service' => 2])->assertOk()->json('items.0');
    $keys = array_keys($item);

    expect(array_search('stato_pagamento', $keys, true))->toBe(52)
        ->and(array_slice($keys, 73, 6))->toBe(['totale_ricavi', 'totale_costi', 'mol_effettivo', 'gia_incassato', 'da_incassare', 'link'])
        ->and($item['stato_pagamento'])->toBe('Rosso ( Insoluto )')
        ->and($item['da_incassare'])->toBe('200.00');
});

it('keeps the Formazione figures of the legacy block', function () {
    extraKeysOrder(5000, 16);

    $item = weaOrdGet($this->key, ['filter_service' => 16])->assertOk()->json('items.0');

    expect($item['gia_incassato'])->toBe('0.00')
        ->and($item['fin_incassi_tot'])->toBe('100.00')
        ->and($item['stato_pagamento'])->toBe('Rosso ( Insoluto )');
});

it('adds the keys to the single commessa and links a project commessa to its own module', function () {
    $order = extraKeysOrder(5000, 7, ['type' => WorkOrderType::Project]);

    $data = callWithToken('GET', '/api/wea/orders/5000', $this->key)->assertOk()->json('data');

    expect(array_keys($data))->toBe(WEA_ORDER_KEYS)
        ->and($data['stato_pagamento'])->toBe('Rosso ( Insoluto )')
        ->and($data['da_incassare'])->toBe('200.00')
        ->and($data['link'])->toBe("https://qnet.example.test/project-work-orders/{$order->id}");
});

it('gives an empty payment status and nothing to collect to a commessa without lines', function () {
    $order = weaOrdOrder();

    $item = weaOrdGet($this->key)->assertOk()->json('items.0');

    expect($item['stato_pagamento'])->toBe('')
        ->and($item['gia_incassato'])->toBe('0.00')
        ->and($item['da_incassare'])->toBe('0.00')
        ->and($item['link'])->toBe("https://qnet.example.test/work-orders/{$order->id}");
});
