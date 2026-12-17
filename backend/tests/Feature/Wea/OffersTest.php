<?php

use App\Enums\CommissionRecipientRole;
use App\Enums\CommissionType;
use App\Models\Contract;
use App\Models\ContractStatus;
use App\Models\Opportunity;
use App\Models\PersonalData;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\QuoteLineCommission;
use App\Models\QuoteWorkflowStatus;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

// Keys of the legacy `Quotation::toArray()` of GET /api/v2/offers, in its order (spec 0464, AC-003),
// then the three WeA additions.
const WEA_OFFER_KEYS = [
    'id', 'number', 'opportunity_id', 'customer_id', 'contact_id', 'title', 'datequotation', 'description',
    'agent_id', 'agent_perc', 'agent_cost', 'signaler_id', 'signaler_perc', 'signaler_cost',
    'supervisor_id', 'supervisor_perc', 'supervisor_cost', 'supplier_id', 'supplier_perc', 'supplier_cost',
    'technical_id', 'technical_perc', 'technical_cost', 'total', 'totalcost', 'advance_payment',
    'assigned_to', 'assigned2_to', 'status_quotation', 'accepted_validated_data', 'accepted_data',
    'declined_data', 'validated_data', 'renewal_date', 'business_unit', 'payment_id', 'sede_id',
    'created_at', 'updated_at', 'quotationservices', 'opportunity', 'customer', 'contact', 'commerciale',
    'segnalatore', 'gruppi_di_lavoro', 'qnet2_id', 'origine', 'customer_qnet2_id',
];

const WEA_OFFER_LINE_KEYS = [
    'id', 'quotation_id', 'service_id', 'description', 'quantity', 'rate', 'price', 'site_id',
    'technical_id', 'technical_perc', 'technical_cost', 'technical_note',
    'supplier_id', 'supplier_perc', 'supplier_cost', 'supplier_note',
    'supervisor_id', 'supervisor_perc', 'supervisor_cost', 'supervisor_note',
    'signaler_id', 'signaler_perc', 'signaler_cost', 'signaler_note',
    'agent_id', 'agent_perc', 'agent_cost', 'agent_note', 'generate_proforma', 'created_at', 'updated_at',
    'service', 'agent', 'supervisor', 'signaler', 'supplier', 'technical', 'site',
];

/**
 * An offer on its own opportunity and customer. `$oldId` marks the offer as migrated from the legacy
 * (its opportunity and customer get `$oldId + 1000` / `$oldId + 2000`).
 *
 * @param  array<string, mixed>  $attributes
 */
function weaOffer(?int $oldId = null, array $attributes = []): Quote
{
    $registry = Registry::factory()->create(['name' => 'Customer '.($oldId ?? 'native'), 'vat_group' => null, 'employee_count' => null]);
    PersonalData::factory()->company()->for($registry, 'personable')->create(['company_name' => $registry->name]);
    $opportunity = Opportunity::factory()->create(['registry_id' => $registry->id, 'name' => '[OLD] Deal '.($oldId ?? 'native')]);
    $quote = Quote::factory()->for($opportunity)->create(['quote_date' => '2026-03-05', ...$attributes]);

    if ($oldId !== null) {
        $registry->forceFill(['old_id' => $oldId + 2000])->save();
        $opportunity->forceFill(['old_id' => $oldId + 1000])->save();
        $quote->forceFill(['old_id' => $oldId])->save();
    }

    return $quote->refresh();
}

function weaOfferLine(Quote $quote, ?int $oldId = null, int $serviceOldId = 77, float $quantity = 2, float $unitPrice = 150): QuoteLine
{
    $product = Product::factory()->create(['name' => '[OLD] Course']);
    $product->forceFill(['old_source' => 'services', 'old_id' => $serviceOldId])->save();
    $line = QuoteLine::factory()->create([
        'quote_id' => $quote->id, 'product_id' => $product->id, 'quantity' => $quantity, 'unit_price' => $unitPrice,
        'net_amount' => $quantity * $unitPrice, 'total_amount' => $quantity * $unitPrice,
    ]);

    if ($oldId !== null) {
        $line->forceFill(['old_id' => $oldId])->save();
    }

    $quote->forceFill(['revenue_net' => $quantity * $unitPrice])->save();

    return $line;
}

function weaOfferStatus(Quote $quote, string $systemKey): void
{
    $quote->forceFill([
        'quote_workflow_status_id' => QuoteWorkflowStatus::whereNull('quote_workflow_id')->where('system_key', $systemKey)->value('id'),
    ])->save();
}

/** @param  array<string, mixed>  $query */
function weaGetOffers(string $key, array $query = []): TestResponse
{
    return callWithToken('GET', '/api/wea/offers?'.http_build_query($query), $key);
}

beforeEach(function () {
    [, $this->key] = createApiClientWithKey();
});

// AC-001
it('answers 403 to a token that is not an API client key', function () {
    $token = User::factory()->create()->createToken('app')->plainTextToken;

    callWithToken('GET', '/api/wea/offers', $token)->assertForbidden();
});

// AC-003
it('serializes an offer with the legacy keys, in the legacy order', function () {
    $quote = weaOffer(5000, ['title' => 'Safety course']);
    $line = weaOfferLine($quote, 9001);

    $referent = Referent::factory()->withPersonalData()->create();
    $referent->forceFill(['old_id' => 31])->save();
    QuoteLineCommission::factory()->create([
        'quote_line_id' => $line->id, 'recipient_role' => CommissionRecipientRole::Commercial,
        'recipient_type' => 'referent', 'recipient_id' => $referent->id,
        'commission_type' => CommissionType::Percentage, 'value' => 4, 'calculated_amount' => 12,
    ]);
    $quote->forceFill(['commercial_id' => $referent->id])->save();

    $item = weaGetOffers($this->key)->assertOk()->json('items.0');

    expect(array_keys($item))->toBe(WEA_OFFER_KEYS)
        ->and(array_keys($item['quotationservices'][0]))->toBe(WEA_OFFER_LINE_KEYS)
        ->and(array_keys($item['opportunity']))->toBe(['id', 'title', 'status'])
        ->and(array_keys($item['customer']))->toBe(['id', 'name', 'city', 'phone', 'email'])
        ->and(array_keys($item['commerciale']))->toBe(['id', 'name', 'last_name'])
        ->and(array_keys($item['quotationservices'][0]['service']))->toBe(['id', 'code', 'title', 'folder', 'category_service'])
        ->and(array_keys($item['quotationservices'][0]['agent']))->toBe(['id', 'name', 'last_name'])
        ->and($item['datequotation'])->toBe('05-03-2026')
        ->and($item['title'])->toBe('Safety course')
        ->and($item['total'])->toBe('300.000')
        ->and($item['quotationservices'][0]['quantity'])->toBe('2.00')
        ->and($item['quotationservices'][0]['price'])->toBe('150.00')
        ->and($item['quotationservices'][0]['agent_perc'])->toBe(4)
        ->and($item['quotationservices'][0]['agent_cost'])->toBe('12.000')
        ->and($item['totalcost'])->toBe('12.000')
        ->and($item['created_at'])->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{6}Z$/');
});

// AC-002
it('puts the legacy id in id and in every nested id, and the qnet-2 id after the legacy keys', function () {
    $quote = weaOffer(5000);
    weaOfferLine($quote, 9001);

    $item = weaGetOffers($this->key)->json('items.0');

    expect($item['id'])->toBe(5000)
        ->and($item['qnet2_id'])->toBe($quote->id)
        ->and($item['origine'])->toBe('legacy')
        ->and($item['opportunity_id'])->toBe(6000)
        ->and($item['opportunity']['id'])->toBe(6000)
        ->and($item['opportunity']['title'])->toBe('Deal 5000')
        ->and($item['customer_id'])->toBe(7000)
        ->and($item['customer']['id'])->toBe(7000)
        ->and($item['customer']['name'])->toBe('Customer 5000')
        ->and($item['customer_qnet2_id'])->toBe($quote->opportunity->registry_id)
        ->and($item['quotationservices'][0]['id'])->toBe(9001)
        ->and($item['quotationservices'][0]['quotation_id'])->toBe(5000)
        ->and($item['quotationservices'][0]['service_id'])->toBe(77)
        ->and($item['quotationservices'][0]['service']['title'])->toBe('Course');
});

// AC-002
it('leaves every id null on an offer born in qnet-2', function () {
    $quote = weaOffer();
    weaOfferLine($quote);

    $item = weaGetOffers($this->key)->json('items.0');

    expect($item['id'])->toBeNull()
        ->and($item['origine'])->toBe('qnet2')
        ->and($item['qnet2_id'])->toBe($quote->id)
        ->and($item['opportunity_id'])->toBeNull()
        ->and($item['customer_id'])->toBeNull()
        ->and($item['customer_qnet2_id'])->not->toBeNull()
        ->and($item['quotationservices'][0]['id'])->toBeNull();
});

it('rebuilds the legacy status from the workflow status and the contract', function () {
    $open = weaOffer(1);
    $lost = weaOffer(2);
    weaOfferStatus($lost, 'closed_lost');
    $wonNoContract = weaOffer(3);
    weaOfferStatus($wonNoContract, 'closed_won');
    $scheduled = weaOffer(4);
    weaOfferStatus($scheduled, 'closed_won');
    Contract::factory()->for($scheduled)->create(['contract_status_id' => ContractStatus::where('name', 'Programmato')->sole()->id, 'accepted_at' => '2026-04-01', 'renewal_date' => '2027-04-01']);
    $terminated = weaOffer(5);
    weaOfferStatus($terminated, 'closed_won');
    Contract::factory()->for($terminated)->create(['contract_status_id' => ContractStatus::where('system_key', 'terminated')->sole()->id, 'terminated_at' => '2026-06-01']);

    $items = collect(weaGetOffers($this->key)->assertOk()->json('items'))->keyBy('id');

    expect($items[1]['status_quotation'])->toBe(0)
        ->and($items[2]['status_quotation'])->toBe(5)
        ->and($items[3]['status_quotation'])->toBe(1)
        ->and($items[4]['status_quotation'])->toBe(2)
        ->and($items[4]['accepted_data'])->toBe('01-04-2026')
        ->and($items[4]['renewal_date'])->toBe('01-04-2027')
        ->and($items[5]['status_quotation'])->toBe(8)
        ->and($items[5]['declined_data'])->toBe('01-06-2026');
});

// AC-004
it('pages like the legacy: limit, page and the page number in pagination.offset', function () {
    foreach ([1, 2, 3] as $id) {
        weaOffer($id, ['quote_date' => "2026-01-0{$id}"]);
    }

    $response = weaGetOffers($this->key, ['page' => 2, 'limit' => 2])->assertOk();

    $response->assertJsonPath('pagination', ['total' => 3, 'offset' => 2, 'limit' => 2, 'total_pages' => 2])
        ->assertJsonPath('export_link', null);
    expect($response->json('items'))->toHaveCount(1)
        ->and($response->json('items.0.id'))->toBe(1);

    $default = weaGetOffers($this->key)->json('pagination');
    expect($default['limit'])->toBe(50)->and($default['offset'])->toBe(1);
});

// D-16
it('takes per_page as a synonym of limit, per_page winning, up to 500 offers a page', function () {
    foreach ([1, 2, 3] as $id) {
        weaOffer($id, ['quote_date' => "2026-01-0{$id}"]);
    }

    expect(weaGetOffers($this->key, ['per_page' => 2])->assertOk()->json('pagination.limit'))->toBe(2)
        ->and(weaGetOffers($this->key, ['per_page' => 1, 'limit' => 2])->json('items'))->toHaveCount(1)
        ->and(weaGetOffers($this->key, ['per_page' => 500])->assertOk()->json('pagination.limit'))->toBe(500);
});

it('orders the offers by date, newest first', function () {
    weaOffer(1, ['quote_date' => '2026-01-01']);
    weaOffer(2, ['quote_date' => '2026-05-01']);

    expect(collect(weaGetOffers($this->key)->json('items'))->pluck('id')->all())->toBe([2, 1]);
});

it('filters by legacy customer id, legacy opportunity id, status and dates', function () {
    weaOffer(1, ['quote_date' => '2026-01-10']);
    $lost = weaOffer(2, ['quote_date' => '2026-02-10']);
    weaOfferStatus($lost, 'closed_lost');

    $ids = fn (array $query): array => collect(weaGetOffers($this->key, $query)->assertOk()->json('items'))->pluck('id')->all();

    expect($ids(['customer_id' => 2002]))->toBe([2])
        ->and($ids(['opportunity_id' => 1001]))->toBe([1])
        ->and($ids(['status_quotation' => 5]))->toBe([2])
        ->and($ids(['status_quotation' => 0]))->toBe([1])
        ->and($ids(['date_from' => '2026-02-01']))->toBe([2])
        ->and($ids(['date_to' => '2026-01-31']))->toBe([1])
        ->and($ids(['customer_id' => 999999]))->toBe([]);
});

it('filters by search text on the title', function () {
    weaOffer(1, ['title' => 'Fire safety']);
    weaOffer(2, ['title' => 'Forklift']);

    expect(collect(weaGetOffers($this->key, ['search' => 'Forkl'])->json('items'))->pluck('id')->all())->toBe([2]);
});

it('rejects the parameters the legacy rejects', function (array $query) {
    weaGetOffers($this->key, $query)->assertUnprocessable();
})->with([
    'limit over 500' => [['limit' => 501]],
    'per_page over 500' => [['per_page' => 501]],
    'page zero' => [['page' => 0]],
    'unknown status' => [['status_quotation' => 7]],
    'bad date' => [['date_from' => 'not-a-date']],
]);

// AC-004, spec 0464 D-9
it('runs the same number of queries whatever the size of the page', function () {
    $count = function (): int {
        DB::enableQueryLog();
        DB::flushQueryLog();
        weaGetOffers($this->key)->assertOk();

        return count(DB::getQueryLog());
    };

    foreach ([1, 2] as $id) {
        weaOfferLine(weaOffer($id), $id, 100 + $id);
    }
    $count(); // the first call also stamps the key's last use
    $few = $count();

    foreach ([3, 4, 5, 6] as $id) {
        weaOfferLine(weaOffer($id), $id, 100 + $id);
    }
    $many = $count();

    expect($many)->toBe($few);
});
