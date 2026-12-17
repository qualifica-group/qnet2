<?php

use App\Models\Product;
use App\Models\ProductTypology;
use App\Models\QuoteLine;
use App\Models\WorkOrder;
use Illuminate\Testing\TestResponse;

// Shared by the WeA orders tests, loaded once by tests/Pest.php (the suite runs in parallel).

// The 50 keys of the legacy `GET /api/v2/orders` row, in its order (spec 0464, AC-003), then the five WeA additions (D-2).
const WEA_ORDER_KEYS = [
    'id', 'title', 'description', 'note', 'contratto_id', 'contratto', 'customer_name', 'customer_id', 'contact_name', 'contact_id',
    'datestart', 'dateend', 'site_address', 'city', 'status', 'status_label', 'stato_consulenza_label', 'date_assigned',
    'ultima_nota', 'data_ultima_nota', 'agent_name', 'signaler_name', 'euro_status', 'tipo_commessa', 'responsabile',
    'partecipante', 'recall_date', 'societa_aziendale', 'business_unit', 'business_unit_id', 'sede_operativa', 'regione',
    'funzione_aziendale', 'nota_contabile', 'importo_ente', 'importo_consulenza', 'avanzamento_commessa', 'ricavi_stimati',
    'costi_stimati', 'mol_stimato', 'ricavi_documentali', 'costi_documentali', 'mol_documentale', 'avanzamento_percentuale',
    'ricavi_economici_perc', 'costi_economici_perc', 'mol_economico_perc', 'fin_incassi_tot', 'fin_uscite_tot', 'fin_delta_tot',
    'qnet2_id', 'origine', 'customer_qnet2_id', 'contratto_qnet2_id', 'updated_at',
];

/**
 * A commessa on its own offer, opportunity and customer. `$oldId` marks it as migrated from the legacy
 * (its offer and customer get `$oldId + 1000` / `$oldId + 2000`).
 *
 * @param  array<string, mixed>  $attributes
 */
function weaOrdOrder(?int $oldId = null, array $attributes = []): WorkOrder
{
    $order = WorkOrder::factory()->create(['title' => 'Order '.($oldId ?? 'native'), 'start_date' => '2026-03-05', ...$attributes]);

    if ($oldId !== null) {
        $order->forceFill(['old_id' => $oldId])->save();
        $order->quote->forceFill(['old_id' => $oldId + 1000])->save();
        $order->quote->opportunity->registry->forceFill(['old_id' => $oldId + 2000])->save();
    }

    return $order->refresh();
}

function weaOrdTypology(string $code): ProductTypology
{
    return ProductTypology::query()->where('code', $code)->first() ?? ProductTypology::factory()->create(['code' => $code]);
}

/** A revenue line of the commessa's offer, assigned to it, for a new product of the typology. */
function weaOrdLine(WorkOrder $order, string $typology, float $quantity, float $unitPrice, ?Product $product = null): QuoteLine
{
    $product ??= Product::factory()->create(['product_typology_id' => weaOrdTypology($typology)->id]);
    $line = QuoteLine::factory()->create([
        'quote_id' => $order->quote_id, 'product_id' => $product->id, 'quantity' => $quantity, 'unit_price' => $unitPrice,
        'net_amount' => $quantity * $unitPrice, 'total_amount' => $quantity * $unitPrice,
    ]);
    $order->quoteLines()->attach($line->id);

    return $line;
}

/** @param  array<string, mixed>  $query */
function weaOrdGet(string $key, array $query = []): TestResponse
{
    return callWithToken('GET', '/api/wea/orders?'.http_build_query($query), $key);
}
