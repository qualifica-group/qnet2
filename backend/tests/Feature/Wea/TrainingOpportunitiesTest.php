<?php

use App\Models\Address;
use App\Models\City;
use App\Models\CompanySite;
use App\Models\Contact;
use App\Models\Opportunity;
use App\Models\OpportunityProductLine;
use App\Models\PersonalData;
use App\Models\ProductCategory;
use App\Models\Province;
use App\Models\Quote;
use App\Models\QuoteWorkflowStatus;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\User;
use App\Services\Wea\TrainingOpportunities\TrainingOpportunityCatalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

// Keys of the legacy `Opportunity::toArray()` of GET /api/v2/opportunities/formazione, in its order
// (spec 0464, AC-003), then the three WeA additions.
const WEA_TRAINING_KEYS = [
    'id', 'title', 'description', 'customer_id', 'contact_id', 'status', 'date_start', 'date_end', 'value',
    'assigned_to', 'commerciale_id', 'segnalatore_id', 'business_unit', 'sede_id', 'source', 'created_at',
    'updated_at', 'fase', 'company', 'assigned', 'commerciale', 'segnalatore', 'sede_operativa',
    'discenti_count', 'tipi_corso', 'annualita', 'corsi', 'province', 'cpi_list', 'operatori', 'discenti',
    'qnet2_id', 'origine', 'customer_qnet2_id',
];

const WEA_TRAINING_LEARNER_KEYS = [
    'id', 'cognome', 'nome', 'codice_fiscale', 'email', 'telefono', 'tipo_corso', 'annualita',
    'provincia_residenza', 'comune_residenza', 'cpi', 'corso_interesse', 'nome_corso_edizione',
    'stato_corso_formazione', 'id_operatore', 'operatore_nome', 'id_stato', 'stato_nome', 'sede',
    'data_inizio_corso', 'data_fine_corso', 'num_ore_totali_corso', 'partner_commerciale',
    'partner_commerciale_id', 'fonte', 'data_richiamo', 'created_at',
];

/**
 * A training opportunity: the GOL learners category, a natural-person anagrafica and one offer.
 * `$oldId` marks the opportunity (and its anagrafica, +1000) as migrated from the legacy.
 *
 * @param  array<string, mixed>  $attributes  opportunity attributes
 */
function weaTrainingOpportunity(?int $oldId = null, array $attributes = [], string $last = 'Rossi', string $first = 'Mario'): Opportunity
{
    $category = ProductCategory::query()->where('old_id', TrainingOpportunityCatalogue::LEARNER_CATEGORY_OLD_ID)->first()
        ?? tap(ProductCategory::factory()->create(), fn (ProductCategory $c) => $c->forceFill(['old_id' => TrainingOpportunityCatalogue::LEARNER_CATEGORY_OLD_ID])->save());

    $registry = Registry::factory()->create(['name' => "$last $first", 'vat_group' => null, 'employee_count' => null]);
    PersonalData::factory()->individual()->for($registry, 'personable')->create([
        'first_name' => $first, 'last_name' => $last, 'tax_code' => strtoupper(substr($last, 0, 3).substr($first, 0, 3).'80A01H501Z'),
    ]);
    $opportunity = Opportunity::factory()->create(['registry_id' => $registry->id, 'name' => "Richiesta corso di formazione per $first $last", ...$attributes]);
    OpportunityProductLine::query()->create(['opportunity_id' => $opportunity->id, 'product_category_id' => $category->id]);
    Quote::factory()->for($opportunity)->create(['quote_date' => '2026-03-05']);

    if ($oldId !== null) {
        $registry->forceFill(['old_id' => $oldId + 1000])->save();
        $opportunity->forceFill(['old_id' => $oldId])->save();
    }

    return $opportunity->refresh();
}

/** @param  array<string, mixed>  $query */
function weaGetTraining(string $key, array $query = []): TestResponse
{
    return callWithToken('GET', '/api/wea/opportunities/formazione?'.http_build_query($query), $key);
}

beforeEach(function () {
    [, $this->key] = createApiClientWithKey();
});

// AC-001
it('answers 403 to a token that is not an API client key', function () {
    $token = User::factory()->create()->createToken('app')->plainTextToken;

    callWithToken('GET', '/api/wea/opportunities/formazione', $token)->assertForbidden();
});

// AC-003
it('serializes an opportunity and its learner with the legacy keys, in the legacy order', function () {
    $opportunity = weaTrainingOpportunity(4000, ['start_date' => '2026-02-03', 'expected_close_date' => '2026-06-30', 'estimated_value' => 1500]);
    $card = PersonalData::query()->where('personable_id', $opportunity->registry_id)->firstOrFail();
    $province = Province::factory()->create(['name' => 'Salerno']);
    $city = City::factory()->create(['name' => 'Rome', 'province_id' => $province->id]);
    Address::factory()->primary()->create(['addressable_type' => 'personal_data', 'addressable_id' => $card->id, 'city_id' => $city->id, 'province_id' => $province->id]);
    Contact::factory()->email()->create(['contactable_type' => 'personal_data', 'contactable_id' => $card->id, 'value' => 'mario@example.test', 'is_primary' => true]);
    Contact::factory()->phone()->create(['contactable_type' => 'personal_data', 'contactable_id' => $card->id, 'value' => '3331112222', 'is_primary' => true]);

    $item = weaGetTraining($this->key)->assertOk()->json('items.0');

    expect(array_keys($item))->toBe(WEA_TRAINING_KEYS)
        ->and(array_keys($item['discenti'][0]))->toBe(WEA_TRAINING_LEARNER_KEYS)
        ->and(array_keys($item['fase']))->toBe(['id', 'title', 'status', 'position'])
        ->and(array_keys($item['company']))->toBe(['id', 'name', 'city', 'phone', 'email', 'assigned', 'assigned2', 'supervisore', 'commerciale', 'segnalatore', 'address_line'])
        ->and($item['title'])->toBe('Richiesta corso di formazione per Mario Rossi')
        ->and($item['date_start'])->toBe('03-02-2026')
        ->and($item['date_end'])->toBe('30-06-2026')
        ->and($item['value'])->toBe('1500.000')
        ->and($item['status'])->toBe(1)
        ->and($item['fase']['title'])->toBe('Nuova')
        ->and($item['discenti_count'])->toBe(1)
        ->and($item['province'])->toBe(['SA'])
        ->and($item['discenti'][0]['cognome'])->toBe('Rossi')
        ->and($item['discenti'][0]['email'])->toBe('mario@example.test')
        ->and($item['discenti'][0]['telefono'])->toBe('3331112222')
        ->and($item['discenti'][0]['comune_residenza'])->toBe('ROMA')
        ->and($item['company']['city'])->toBe('ROMA')
        ->and($item['discenti'][0]['provincia_residenza'])->toBe('SA')
        ->and($item['business_unit'])->toBeNull();

    foreach (['SA', 'sa', 'Salerno'] as $value) {
        expect(weaGetTraining($this->key, ['provincia_residenza' => $value])->assertOk()->json('pagination.total'))->toBe(1);
    }
    expect(weaGetTraining($this->key, ['provincia_residenza' => 'MI'])->assertOk()->json('pagination.total'))->toBe(0);
});

// AC-002
it('puts the legacy id in the id fields and the qnet-2 id in the added keys', function () {
    $legacy = weaTrainingOpportunity(4000);
    $native = weaTrainingOpportunity(null, [], 'Verdi', 'Anna');
    $referent = Referent::factory()->withPersonalData()->create();
    $referent->forceFill(['old_id' => 31])->save();
    $legacy->forceFill(['reporter_id' => $referent->id])->save();

    $items = collect(weaGetTraining($this->key)->assertOk()->json('items'))->keyBy('qnet2_id');

    expect($items[$legacy->id])->toMatchArray([
        'id' => 4000, 'customer_id' => 5000, 'origine' => 'legacy', 'customer_qnet2_id' => $legacy->registry_id, 'segnalatore_id' => 31,
    ])->and($items[$legacy->id]['company']['id'])->toBe(5000)
        ->and($items[$native->id])->toMatchArray(['id' => null, 'customer_id' => null, 'origine' => 'qnet2', 'customer_qnet2_id' => $native->registry_id])
        ->and($items[$native->id]['company']['id'])->toBeNull();
});

// AC-004
it('lists only the opportunities of the learners category with a natural-person anagrafica', function () {
    $training = weaTrainingOpportunity(1);
    $other = Opportunity::factory()->create();
    $company = weaTrainingOpportunity(2);
    PersonalData::query()->where('personable_id', $company->registry_id)->update(['type' => 'company']);

    $ids = collect(weaGetTraining($this->key)->assertOk()->json('items'))->pluck('qnet2_id')->all();

    expect($ids)->toBe([$training->id])->and($other->id)->not->toBeIn($ids);
});

// AC-004
it('paginates with the legacy defaults and returns the page number as offset', function () {
    foreach (range(1, 3) as $n) {
        $opportunity = weaTrainingOpportunity($n, [], "Last$n", "First$n");
        DB::table('opportunities')->where('id', $opportunity->id)->update(['updated_at' => now()->subDays($n)]);
    }

    $first = weaGetTraining($this->key, ['per_page' => 2])->assertOk();
    $second = weaGetTraining($this->key, ['per_page' => 2, 'page' => 2])->assertOk();
    $default = weaGetTraining($this->key)->assertOk();

    expect($first->json('pagination'))->toBe(['total' => 3, 'offset' => 1, 'limit' => 2, 'total_pages' => 2])
        ->and(array_column($first->json('items'), 'id'))->toBe([1, 2])
        ->and($second->json('pagination'))->toBe(['total' => 3, 'offset' => 2, 'limit' => 2, 'total_pages' => 2])
        ->and(array_column($second->json('items'), 'id'))->toBe([3])
        ->and($default->json('pagination.limit'))->toBe(50)
        ->and($default->json('export_link'))->toBeNull();

    weaGetTraining($this->key, ['per_page' => 101])->assertUnprocessable();
});

// AC-004
it('filters by customer, learner search and offer status', function () {
    weaTrainingOpportunity(1, [], 'Bianchi', 'Luca');
    $won = weaTrainingOpportunity(2, [], 'Neri', 'Paola');
    $wonStatus = QuoteWorkflowStatus::query()->whereNull('quote_workflow_id')->where('system_key', 'closed_won')->value('id');
    Quote::query()->where('opportunity_id', $won->id)->update(['quote_workflow_status_id' => $wonStatus]);

    $byCustomer = weaGetTraining($this->key, ['customer_id' => 1001])->assertOk();
    $bySearch = weaGetTraining($this->key, ['search' => 'Neri'])->assertOk();
    $byStatus = weaGetTraining($this->key, ['status' => 7])->assertOk();
    $byWorkflow = weaGetTraining($this->key, ['workflow_status' => 'closed'])->assertOk();

    expect(array_column($byCustomer->json('items'), 'id'))->toBe([1])
        ->and(array_column($bySearch->json('items'), 'id'))->toBe([2])
        ->and(array_column($byStatus->json('items'), 'id'))->toBe([2])
        ->and($byStatus->json('items.0.fase'))->toBe(['id' => 7, 'title' => 'Accettato ', 'status' => 'closed', 'position' => 5])
        ->and(array_column($byWorkflow->json('items'), 'id'))->toBe([2]);
});

// AC-004
it('filters by the phase shown: a won offer outranks a pending one', function () {
    $mixed = weaTrainingOpportunity(1, [], 'Misti', 'Offerte');
    $pendingOnly = weaTrainingOpportunity(2, [], 'Solo', 'Attesa');
    $statusOf = fn (string $group) => QuoteWorkflowStatus::query()->where('group', $group)->value('id')
        ?? QuoteWorkflowStatus::factory()->create(['group' => $group])->id;
    Quote::query()->where('opportunity_id', $mixed->id)->update(['quote_workflow_status_id' => $statusOf('closed_won')]);
    Quote::factory()->for($mixed)->create(['quote_workflow_status_id' => $statusOf('pending')]);
    Quote::query()->where('opportunity_id', $pendingOnly->id)->update(['quote_workflow_status_id' => $statusOf('pending')]);

    $ids = fn (array $query) => array_column(weaGetTraining($this->key, $query)->assertOk()->json('items'), 'id');

    expect($ids(['status' => 7]))->toBe([1])
        ->and($ids(['status' => 4]))->toBe([2])
        ->and($ids(['workflow_status' => 'pending']))->toBe([2])
        ->and($ids(['workflow_status' => 'closed']))->toBe([1])
        ->and($ids(['status' => 8]))->toBe([])
        ->and(weaGetTraining($this->key)->json('items.0.status'))->toBeIn([4, 7]);
});

// AC-004
it('filters by the first manager and by the business unit through legacy ids', function () {
    $first = weaTrainingOpportunity(1, [], 'Primo', 'Utente');
    $second = weaTrainingOpportunity(2, [], 'Secondo', 'Utente');
    $user = User::factory()->create();
    $user->forceFill(['old_id' => 77])->save();
    DB::table('opportunity_user')->insert(['opportunity_id' => $first->id, 'user_id' => $user->id, 'position' => 1]);
    DB::table('opportunity_user')->insert(['opportunity_id' => $second->id, 'user_id' => $user->id, 'position' => 2]);
    $site = CompanySite::factory()->create(['name' => '[OLD] Unit']);
    $site->forceFill(['old_id' => 9])->save();
    Quote::query()->where('opportunity_id', $second->id)->update(['company_site_id' => $site->id]);

    $ids = fn (array $query) => array_column(weaGetTraining($this->key, $query)->assertOk()->json('items'), 'id');
    $item = collect(weaGetTraining($this->key)->json('items'))->firstWhere('id', 1);
    $unit = collect(weaGetTraining($this->key)->json('items'))->firstWhere('id', 2)['business_unit'];

    expect($ids(['assigned_to' => 77]))->toBe([1])
        ->and($ids(['business_unit' => 9]))->toBe([2])
        ->and($ids(['business_unit' => 10]))->toBe([])
        ->and($item['assigned_to'])->toBe(77)
        ->and($unit)->toBe(['id' => 9, 'name' => 'Unit']);
});

// AC-004
it('rejects parameters outside the legacy domain', function () {
    weaGetTraining($this->key, ['workflow_status' => 'weird'])->assertUnprocessable();
    weaGetTraining($this->key, ['tipo_corso' => 'xyz'])->assertUnprocessable();
});

// AC-005
it('loads a page without a query per row', function () {
    $create = function (int $from, int $to): void {
        foreach (range($from, $to) as $n) {
            $opportunity = weaTrainingOpportunity($n, [], "Last$n", "First$n");
            $referent = Referent::factory()->withPersonalData()->create();
            $opportunity->forceFill(['reporter_id' => $referent->id, 'commercial_id' => $referent->id])->save();
            Quote::query()->where('opportunity_id', $opportunity->id)->update(['operator_id' => User::factory()->create()->id, 'commercial_partner_id' => $referent->id]);
        }
    };
    $queries = function (): int {
        DB::flushQueryLog();
        weaGetTraining($this->key)->assertOk();

        return count(DB::getQueryLog());
    };

    $create(1, 6);
    weaGetTraining($this->key)->assertOk();
    DB::enableQueryLog();
    $withSix = $queries();
    $create(7, 12);

    expect($queries())->toBe($withSix);
});
