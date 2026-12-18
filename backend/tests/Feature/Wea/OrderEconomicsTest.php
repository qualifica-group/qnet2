<?php

use App\Enums\CommissionOrigin;
use App\Enums\CommissionRecipientRole;
use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Models\Product;
use App\Models\ProductSupplier;
use App\Models\ProformaRequest;
use App\Models\PurchaseOrder;
use App\Models\QuoteLine;
use App\Models\QuoteLineCommission;
use App\Models\WorkOrderProgressEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    [, $this->key] = createApiClientWithKey();
});

// AC-005 (formulas)
it('computes the consultancy and institution amounts with the fixed legacy scales', function () {
    $order = weaOrdOrder(5000);
    weaOrdLine($order, 'consultancy', 2, 150);
    weaOrdLine($order, 'institution', 3, 1000);

    $item = weaOrdGet($this->key)->assertOk()->json('items.0');

    expect($item['importo_consulenza'])->toBe('300.0000')
        ->and($item['importo_ente'])->toBe('3000.0000')
        ->and($item['ricavi_stimati'])->toBe('3300.000000000')
        ->and($item['costi_stimati'])->toBe('0.0000')
        ->and($item['mol_stimato'])->toBe('3300.000000000')
        ->and($item['ricavi_documentali'])->toBe('0.00')
        ->and($item['avanzamento_percentuale'])->toBe('0')
        ->and($item['avanzamento_commessa'])->toBe('0% - ')
        ->and($item['ricavi_economici_perc'])->toBe('0.0000000000000')
        ->and($item['costi_economici_perc'])->toBe('0.00000000')
        ->and($item['fin_uscite_tot'])->toBe('0.00');
});

// AC-005 (formulas)
it('values an institution line with a default supplier at the supplier share of its unit price, quantity ignored as in the legacy', function () {
    $order = weaOrdOrder(5000);
    $product = Product::factory()->create(['product_typology_id' => weaOrdTypology('institution')->id]);
    ProductSupplier::factory()->default()->create(['product_id' => $product->id]);
    $line = weaOrdLine($order, 'institution', 3, 1000, $product);
    QuoteLineCommission::factory()->create([
        'quote_line_id' => $line->id, 'recipient_role' => CommissionRecipientRole::Supplier, 'value' => 30, 'calculated_amount' => 900,
    ]);

    $item = weaOrdGet($this->key)->assertOk()->json('items.0');

    expect($item['importo_ente'])->toBe('3000.0000')
        ->and($item['ricavi_stimati'])->toBe('300.000000000')
        ->and($item['mol_stimato'])->toBe('300.000000000');
});

// AC-005 (formulas)
it('adds the costs of the offer service and the agent commissions to the estimated costs', function () {
    $order = weaOrdOrder();
    $line = weaOrdLine($order, 'consultancy', 2, 150);
    QuoteLine::factory()->cost()->create([
        'quote_id' => $order->quote_id, 'product_id' => Product::factory()->create()->id, 'offer_line_id' => $line->id, 'quantity' => 4, 'unit_price' => 25,
    ]);
    QuoteLineCommission::factory()->create(['quote_line_id' => $line->id, 'recipient_role' => CommissionRecipientRole::Reporter, 'calculated_amount' => 10.5]);
    QuoteLineCommission::factory()->create(['quote_line_id' => $line->id, 'recipient_role' => CommissionRecipientRole::Supplier, 'calculated_amount' => 77]);

    $item = weaOrdGet($this->key)->assertOk()->json('items.0');

    expect($item['costi_stimati'])->toBe('110.5000')
        ->and($item['mol_stimato'])->toBe('189.500000000');
});

// AC-005 (formulas)
it('counts only the manual commissions of a migrated commessa', function () {
    $order = weaOrdOrder(5000);
    $line = weaOrdLine($order, 'consultancy', 1, 100);
    QuoteLineCommission::factory()->create(['quote_line_id' => $line->id, 'calculated_amount' => 5, 'origin' => CommissionOrigin::ManualOverride]);
    QuoteLineCommission::factory()->create(['quote_line_id' => $line->id, 'recipient_role' => CommissionRecipientRole::Supervisor, 'calculated_amount' => 9, 'origin' => CommissionOrigin::Recipient]);

    expect(weaOrdGet($this->key)->json('items.0.costi_stimati'))->toBe('5.0000');
});

// AC-005 (formulas)
it('derives the economic and documentary figures from the progress, invoices and purchase orders', function () {
    $order = weaOrdOrder(5000);
    weaOrdLine($order, 'consultancy', 2, 150);
    WorkOrderProgressEntry::factory()->forWorkOrder($order)->increment(30, '2026-04-10')->create();
    WorkOrderProgressEntry::factory()->forWorkOrder($order)->increment(20, '2026-05-02')->create();
    $invoice = Invoice::factory()->create(['work_order_id' => $order->id, 'net_amount' => 250]);
    InvoiceInstallment::factory()->create(['invoice_id' => $invoice->id, 'collected_amount' => 100]);
    Invoice::factory()->create(['work_order_id' => $order->id, 'net_amount' => 999])->forceFill(['old_source' => 'proforma_ente'])->save();
    PurchaseOrder::factory()->create(['work_order_id' => $order->id])->forceFill(['grand_total' => 40])->save();
    ProformaRequest::factory()->issued()->create(['work_order_id' => $order->id]);

    $item = weaOrdGet($this->key)->assertOk()->json('items.0');

    expect($item['avanzamento_percentuale'])->toBe('50')
        ->and($item['avanzamento_commessa'])->toBe('50% - 02-05-2026')
        ->and($item['ricavi_economici_perc'])->toBe('150.0000000000000')
        ->and($item['mol_economico_perc'])->toBe('150.0000000000000')
        ->and($item['ricavi_documentali'])->toBe('250.00')
        ->and($item['costi_documentali'])->toBe('40.00')
        ->and($item['mol_documentale'])->toBe('210.00')
        ->and($item['fin_incassi_tot'])->toBe('100.00')
        ->and($item['fin_delta_tot'])->toBe('100.00')
        ->and($item['euro_status'])->toBe('Proforma emessa');
});
