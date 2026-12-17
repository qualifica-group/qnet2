<?php

use App\Enums\WorkOrderWorkPhase;
use App\Migrations\Sources\ProductsSource;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    [, $this->key] = createApiClientWithKey();
});

// AC-001
it('answers 403 to a token that is not an API client key', function (string $uri) {
    $token = User::factory()->create()->createToken('app')->plainTextToken;

    callWithToken('GET', $uri, $token)->assertForbidden();
})->with(['/api/wea/orders', '/api/wea/orders/1', '/api/wea/orders/by-qnet2/1']);

// AC-003
it('serializes a commessa with the legacy keys, in the legacy order and with the legacy types', function () {
    weaOrdLine($order = weaOrdOrder(5000, ['work_phase' => WorkOrderWorkPhase::InProgress, 'description' => 'Some notes']), 'consultancy', 2, 150);

    $item = weaOrdGet($this->key)->assertOk()->json('items.0');

    expect(array_keys($item))->toBe(WEA_ORDER_KEYS)
        ->and($item['id'])->toBe(5000)
        ->and($item['qnet2_id'])->toBe($order->id)
        ->and($item['codice_commessa'])->toBe($order->code)
        ->and($item['codice_commessa'])->toStartWith('COM-')
        ->and($item['origine'])->toBe('legacy')
        ->and($item['contratto_id'])->toBe(6000)
        ->and($item['contratto_qnet2_id'])->toBe($order->quote_id)
        ->and($item['customer_id'])->toBe(7000)
        ->and($item['customer_qnet2_id'])->toBe($order->quote->opportunity->registry_id)
        ->and($item['datestart'])->toBe('05-03-2026')
        ->and($item['status'])->toBe(2)
        ->and($item['status_label'])->toBe('In Lavorazione')
        ->and($item['tipo_commessa'])->toBe('Lavorazione')
        ->and($item['note'])->toBe('Some notes')
        ->and($item['description'])->toBeNull()
        ->and($item['responsabile'])->toBe(' ')
        ->and($item['sede_operativa'])->toBe(' - ')
        ->and($item['euro_status'])->toBe('')
        ->and($item['updated_at'])->toEndWith('.000000Z');
});

// AC-002
it('leaves the legacy id empty on a commessa born in qnet-2 and keeps its own id apart', function () {
    $order = weaOrdOrder();

    $item = weaOrdGet($this->key)->assertOk()->json('items.0');

    expect($item['id'])->toBeNull()
        ->and($item['origine'])->toBe('qnet2')
        ->and($item['qnet2_id'])->toBe($order->id)
        ->and($item['contratto_id'])->toBeNull()
        ->and($item['customer_id'])->toBeNull()
        ->and($item['customer_qnet2_id'])->not->toBeNull();
});

// AC-002
it('shows a commessa by its legacy number and answers 404 to an unknown one', function () {
    $order = weaOrdOrder(5000);
    weaOrdOrder(5001);

    $response = callWithToken('GET', '/api/wea/orders/5000', $this->key)->assertOk();

    expect($response->json('success'))->toBeTrue()
        ->and(array_keys($response->json('data')))->toBe(WEA_ORDER_KEYS)
        ->and($response->json('data.qnet2_id'))->toBe($order->id);

    callWithToken('GET', '/api/wea/orders/999999', $this->key)
        ->assertNotFound()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Commessa non trovata');
});

// AC-002
it('shows a commessa by its qnet-2 id, whatever its origin', function () {
    $native = weaOrdOrder();
    $migrated = weaOrdOrder(5000);

    callWithToken('GET', '/api/wea/orders/by-qnet2/'.$native->id, $this->key)->assertOk()
        ->assertJsonPath('data.id', null)->assertJsonPath('data.qnet2_id', $native->id);
    callWithToken('GET', '/api/wea/orders/by-qnet2/'.$migrated->id, $this->key)->assertOk()
        ->assertJsonPath('data.id', 5000);
    callWithToken('GET', '/api/wea/orders/by-qnet2/999999', $this->key)->assertNotFound()
        ->assertJsonPath('message', 'Commessa non trovata');
});

// AC-004
it('paginates with the legacy defaults, a row offset and a limit of 500', function () {
    foreach (range(1, 5) as $n) {
        weaOrdOrder(5000 + $n);
    }

    $default = weaOrdGet($this->key)->assertOk();
    $second = weaOrdGet($this->key, ['per_page' => 2, 'page' => 2])->assertOk();

    expect($default->json('pagination'))->toBe(['total' => 5, 'offset' => 0, 'limit' => 15, 'total_pages' => 1])
        ->and($default->json('export_link'))->toBeNull()
        ->and($second->json('pagination'))->toBe(['total' => 5, 'offset' => 2, 'limit' => 2, 'total_pages' => 3])
        ->and(array_column($second->json('items'), 'id'))->toBe([5003, 5002]);

    weaOrdGet($this->key, ['per_page' => 500])->assertOk();
    weaOrdGet($this->key, ['per_page' => 501])->assertStatus(422);
    weaOrdGet($this->key, ['page' => 0])->assertStatus(422);
});

// AC-004
it('answers an empty page past the last one', function () {
    weaOrdOrder(5000);

    $response = weaOrdGet($this->key, ['page' => 3])->assertOk();

    expect($response->json('items'))->toBe([])->and($response->json('pagination.total'))->toBe(1);
});

it('filters by status, search, customer, month and the sort allow-list', function () {
    $closed = weaOrdOrder(5001, ['title' => 'Alpha course', 'work_phase' => WorkOrderWorkPhase::Completed, 'start_date' => now()->startOfYear()->addMonths(2)->toDateString()]);
    weaOrdOrder(5002, ['title' => 'Beta audit', 'start_date' => '2026-07-01']);

    $ids = static fn (array $query): array => array_column(weaOrdGet(test()->key, $query)->assertOk()->json('items'), 'id');

    expect($ids(['status' => 3]))->toBe([5001])
        ->and($ids(['status' => -1]))->toBe([5002, 5001])
        ->and($ids(['search' => 'audit']))->toBe([5002])
        ->and($ids(['customer_id' => 7001]))->toBe([5001])
        ->and($ids(['month' => 3]))->toBe([5001])
        ->and($ids(['sort_by' => 'title', 'sort_direction' => 'asc']))->toBe([5001, 5002]);

    weaOrdGet($this->key, ['sort_by' => 'title; drop table users'])->assertStatus(422);
    weaOrdGet($this->key, ['status' => 5])->assertStatus(422);
    expect($closed->old_id)->toBe(5001);
});

// D-10
it('lists under filter_service the commesse with a line of that code, with only the common keys when the service has no block', function () {
    $withCode = weaOrdOrder(5001);
    $product = Product::factory()->create();
    $product->forceFill(['old_source' => ProductsSource::OLD_SOURCE, 'old_id' => $product->id, 'legacy_service_code' => 4])->save();
    weaOrdLine($withCode, 'consultancy', 1, 100, $product);
    weaOrdLine(weaOrdOrder(5002), 'consultancy', 1, 100);

    $response = weaOrdGet($this->key, ['filter_service' => 4])->assertOk();

    expect(array_column($response->json('items'), 'id'))->toBe([5001])
        ->and(array_keys($response->json('items.0')))->toBe(WEA_ORDER_KEYS)
        ->and($response->json('pagination.total'))->toBe(1);

    weaOrdGet($this->key, ['filter_service' => 99])->assertStatus(422);
});

// D-9
it('loads a page of commesse without a query per commessa', function () {
    foreach (range(1, 6) as $n) {
        weaOrdLine(weaOrdOrder(5000 + $n), 'consultancy', 1, 10);
    }

    weaOrdGet($this->key, ['per_page' => 6])->assertOk();

    $queries = 0;
    DB::listen(function () use (&$queries): void {
        $queries++;
    });
    weaOrdGet($this->key, ['per_page' => 6])->assertOk();
    $six = $queries;

    weaOrdLine(weaOrdOrder(5010), 'consultancy', 1, 10);
    weaOrdLine(weaOrdOrder(5011), 'consultancy', 1, 10);
    $queries = 0;
    weaOrdGet($this->key, ['per_page' => 8])->assertOk();

    expect($queries)->toBe($six);
});

// D-13
it('reads the legacy end date off the trailing line of the description', function () {
    weaOrdOrder(5001, ['description' => "First note\n\nData fine (legacy): 05/06/2026"]);
    weaOrdOrder(5002, ['description' => 'Data fine (legacy): 10/07/2025']);
    weaOrdOrder(5003, ['description' => 'Plain note']);
    weaOrdOrder(5004, ['description' => "Data fine (legacy): 10/07/2025\n\nthen text"]);

    $items = collect(weaOrdGet($this->key)->assertOk()->json('items'))->keyBy('id');

    expect([$items[5001]['note'], $items[5001]['dateend']])->toBe(['First note', '05-06-2026'])
        ->and([$items[5002]['note'], $items[5002]['dateend']])->toBe([null, '10-07-2025'])
        ->and([$items[5003]['note'], $items[5003]['dateend']])->toBe(['Plain note', null])
        ->and([$items[5004]['note'], $items[5004]['dateend']])->toBe(["Data fine (legacy): 10/07/2025\n\nthen text", null]);
});

// D-4
it('never prints the [OLD] mark in a person name, first or last', function () {
    $order = weaOrdOrder(5000);
    $user = User::factory()->create(['name' => 'Pasquale']);
    $user->personalData()->create(['type' => 'individual', 'first_name' => '[OLD] Pasquale', 'last_name' => '[OLD] Persico']);
    $order->supervisors()->attach($user->id);
    $order->participants()->attach($user->id, ['position' => 0]);

    $item = weaOrdGet($this->key)->assertOk()->json('items.0');

    expect($item['responsabile'])->toBe('Persico Pasquale')
        ->and($item['partecipante'])->toBe('Persico Pasquale');
});
