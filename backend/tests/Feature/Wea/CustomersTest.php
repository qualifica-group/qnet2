<?php

use App\Enums\AgreementStatusEnum;
use App\Enums\ContactTypeEnum;
use App\Enums\SiteTypeEnum;
use App\Enums\SizeClassEnum;
use App\Models\Address;
use App\Models\City;
use App\Models\Contact;
use App\Models\Country;
use App\Models\CustomFieldValue;
use App\Models\PersonalData;
use App\Models\Province;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\Source;
use App\Models\State;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

// Keys of the legacy CompanyResource, in its order (spec 0464, AC-003), then the two WeA additions.
const WEA_CUSTOMER_KEYS = [
    'id',
    'name',
    'email',
    'pec',
    'phone',
    'phone2',
    'fax',
    'fiscalcode',
    'piva',
    'gruppo_iva',
    'source_id',
    'sdi',
    'address',
    'address_line',
    'site_address',
    'site_address_label',
    'address2',
    'city',
    'zip',
    'province_id',
    'province_row_id',
    'province_sigla',
    'province_name',
    'province',
    'nation_id',
    'nation',
    'nation_description',
    'website',
    'employees',
    'number_of_employees',
    'responsible',
    'responsible_phone',
    'responsible_email',
    'responsible2',
    'responsible2_phone',
    'responsible2_email',
    'service_id',
    'is_supplier',
    'is_private',
    'note',
    'ateco_ids',
    'codici_ateco',
    'sector_ea',
    'comunicazione_email',
    'agreement_status',
    'agreement_status_label',
    'note_convenzione',
    'size_class',
    'size_class_label',
    'assigned_id',
    'assigned',
    'assigned2_id',
    'assigned2',
    'commercial_supervisor_id',
    'commercial_supervisor_text',
    'commercial_supervisor',
    'assigned_by',
    'assigned_by_user',
    'agent_id',
    'agent',
    'agent_full_name',
    'signaler_id',
    'signaler',
    'signaler_full_name',
    'tag',
    'tag_ids',
    'log_notes_count',
    'created_at',
    'updated_at',
    'qnet2_id',
    'origine',
];

/**
 * A legal-person registry with its card; `$oldId` marks it as migrated from the legacy.
 *
 * @param  array<string, mixed>  $registry
 * @param  array<string, mixed>  $card
 */
function weaCustomer(string $name, ?int $oldId = null, array $registry = [], array $card = []): Registry
{
    $customer = Registry::factory()->create(array_merge(['name' => $name, 'vat_group' => null, 'employee_count' => null], $registry));
    PersonalData::factory()->company()->for($customer, 'personable')->create(array_merge(['company_name' => $name], $card));

    if ($oldId !== null) {
        $customer->forceFill(['old_id' => $oldId])->save();
    }

    return $customer;
}

function weaCustomerContact(Registry $customer, ContactTypeEnum $type, string $value, bool $primary = true, ?string $label = null): void
{
    Contact::factory()->for($customer->personalData, 'contactable')->create([
        'type' => $type->value, 'value' => $value, 'is_primary' => $primary, 'label' => $label,
    ]);
}

/** @return array{0: Country, 1: Province, 2: City} Italy / Naples / Naples with the usual ancestry. */
function weaItalianGeo(): array
{
    $country = Country::factory()->create(['iso2' => 'IT', 'name' => 'Italy']);
    $state = State::factory()->create(['country_id' => $country->id, 'name' => 'Campania']);
    $province = Province::factory()->create(['country_id' => $country->id, 'state_id' => $state->id, 'name' => 'Naples', 'country_code' => 'IT']);
    $city = City::factory()->create(['country_id' => $country->id, 'state_id' => $state->id, 'province_id' => $province->id, 'name' => 'Frattamaggiore']);

    return [$country, $province, $city];
}

function weaGetCustomers(string $key, array $query = []): TestResponse
{
    return callWithToken('GET', '/api/wea/customers?'.http_build_query($query), $key);
}

beforeEach(function () {
    [$this->client, $this->key] = createApiClientWithKey();
});

// AC-001
it('answers 401 without a token and 403 with a token that is not a client key', function () {
    app('auth')->forgetGuards();
    $this->getJson('/api/wea/customers')->assertUnauthorized();

    $loginToken = createClientLoginToken(User::factory()->create(), $this->client);
    callWithToken('GET', '/api/wea/customers', $loginToken)->assertForbidden();

    weaGetCustomers($this->key)->assertOk();
});

// AC-003
it('serializes a customer with the legacy keys in the legacy order and JSON types', function () {
    [$country, $province, $city] = weaItalianGeo();
    $supervisor = User::factory()->create(['old_id' => 7]);
    $manager = User::factory()->create(['old_id' => 19]);
    $agent = Referent::factory()->create(['old_id' => 31, 'name' => 'Rossi Mario']);
    $source = Source::factory()->create(['name' => 'Diretto']);
    $customer = weaCustomer('Acme Srl', 12, [
        'source_id' => $source->id, 'supervisor_id' => $supervisor->id, 'commercial_id' => $agent->id,
        'is_supplier' => true, 'agreement_status' => AgreementStatusEnum::Agreed->value,
        'size_class' => SizeClassEnum::Small->value, 'employee_count' => 40,
    ], ['tax_code' => 'ACMCRL80A01F839X', 'vat_number' => '01234567890', 'sdi_code' => 'ABC1234']);
    $customer->managers()->attach($manager->id, ['position' => 1]);
    weaCustomerContact($customer, ContactTypeEnum::Email, 'info@acme.test');
    weaCustomerContact($customer, ContactTypeEnum::Phone, '081111111');
    weaCustomerContact($customer, ContactTypeEnum::Phone, '082222222', primary: false);
    Address::factory()->for($customer->personalData, 'addressable')->primary()->create([
        'site_type' => SiteTypeEnum::LegalSeat->value, 'line1' => 'via roma 1', 'postal_code' => '80027',
        'city_id' => $city->id, 'province_id' => $province->id, 'state_id' => $city->state_id, 'country_id' => $country->id,
    ]);

    $item = weaGetCustomers($this->key)->assertOk()->json('items.0');

    expect(array_keys($item))->toBe(WEA_CUSTOMER_KEYS)
        ->and($item)->toMatchArray([
            'id' => 12, 'name' => 'Acme Srl', 'email' => 'info@acme.test', 'phone' => '081111111', 'phone2' => '082222222',
            'fiscalcode' => 'ACMCRL80A01F839X', 'piva' => '01234567890', 'sdi' => 'ABC1234', 'source_id' => 'Diretto',
            'address' => 'Via roma 1<br>80027 - Frattamaggiore (NA)', 'address_line' => 'via roma 1',
            'site_address' => -1, 'site_address_label' => 'Registered Office', 'city' => 'Frattamaggiore', 'zip' => '80027',
            'province_id' => 'NA', 'province_row_id' => 58, 'province_name' => 'Napoli', 'nation_id' => 118, 'nation' => 'Italia',
            'number_of_employees' => 40, 'employees' => null, 'is_supplier' => true, 'is_private' => false,
            'agreement_status' => 3, 'agreement_status_label' => 'Convenzionato', 'size_class' => 'piccola', 'size_class_label' => 'Piccola',
            'ateco_ids' => [], 'codici_ateco' => '', 'tag' => '', 'tag_ids' => [],
            'assigned_id' => 19, 'commercial_supervisor_id' => 7, 'agent_id' => 31, 'agent_full_name' => 'Rossi Mario',
            'qnet2_id' => $customer->id, 'origine' => 'legacy',
        ])
        ->and($item['province'])->toBe(['id' => 58, 'sigla' => 'NA', 'provincia' => 'Napoli', 'regione' => 'Campania'])
        ->and($item['assigned']['id'])->toBe(19)
        ->and($item['assigned2'])->toBeNull()
        ->and($item['signaler'])->toBeNull()
        ->and($item['log_notes_count'])->toBe(Activity::query()->where('subject_id', $customer->id)->where('subject_type', 'registry')->count())
        ->and($item['created_at'])->toEndWith('.000000Z');
});

// AC-002
it('puts the legacy number in every id and keeps the qnet-2 number apart', function () {
    $migratedUser = User::factory()->create(['old_id' => 19]);
    $nativeUser = User::factory()->create();
    $migrated = weaCustomer('Migrated Srl', 5);
    $native = weaCustomer('Native Srl');
    $native->managers()->attach($nativeUser->id, ['position' => 1]);
    $migrated->managers()->attach($migratedUser->id, ['position' => 1]);
    $tag = Tag::factory()->create(['name' => 'ISO']);
    $tag->forceFill(['old_id' => 17])->save();
    $nativeTag = Tag::factory()->create(['name' => 'Nuovo']);
    CustomFieldValue::create(['entity_type' => 'registries', 'entity_id' => $migrated->id, 'values' => ['tags' => [$tag->id, $nativeTag->id]]]);

    $items = collect(weaGetCustomers($this->key, ['sort_by' => 'id', 'sort_direction' => 'asc'])->assertOk()->json('items'))->keyBy('qnet2_id');

    expect($items[$migrated->id])->toMatchArray(['id' => 5, 'origine' => 'legacy', 'assigned_id' => 19, 'tag' => 'ISO - Nuovo', 'tag_ids' => [17]])
        ->and($items[$native->id])->toMatchArray(['id' => null, 'origine' => 'qnet2', 'assigned_id' => null])
        ->and($items[$native->id]['assigned']['id'])->toBeNull()
        ->and($items[$native->id]['assigned']['email'])->toBe($nativeUser->email)
        ->and(array_column(array_values($items->all()), 'qnet2_id'))->toBe([$migrated->id, $native->id]);
});

it('drops the qnet-2 [OLD] mark from names', function () {
    weaCustomer('[OLD] Vecchia Srl', 3);

    weaGetCustomers($this->key)->assertOk()->assertJsonPath('items.0.name', 'Vecchia Srl');
});

// AC-004
it('pages with the legacy defaults, limits and row offset', function () {
    foreach (range(1, 17) as $n) {
        weaCustomer(sprintf('Customer %02d', $n), $n);
    }

    $default = weaGetCustomers($this->key, ['sort_by' => 'id', 'sort_direction' => 'asc'])->assertOk();
    expect($default->json('items'))->toHaveCount(15)
        ->and($default->json('export_link'))->toBeNull()
        ->and($default->json('pagination'))->toBe(['total' => 17, 'offset' => 0, 'limit' => 15, 'total_pages' => 2]);

    $second = weaGetCustomers($this->key, ['page' => 2, 'per_page' => 5, 'sort_by' => 'id', 'sort_direction' => 'asc'])->assertOk();
    expect($second->json('items.0.id'))->toBe(6)
        ->and($second->json('pagination'))->toBe(['total' => 17, 'offset' => 5, 'limit' => 5, 'total_pages' => 4]);

    $explicit = weaGetCustomers($this->key, ['limit' => 4, 'offset' => 10, 'page' => 3, 'sort_by' => 'id', 'sort_direction' => 'asc'])->assertOk();
    expect($explicit->json('items.0.id'))->toBe(11)
        ->and($explicit->json('pagination.offset'))->toBe(10);

    weaGetCustomers($this->key, ['per_page' => 101])->assertUnprocessable()->assertJsonValidationErrors('per_page');
    weaGetCustomers($this->key, ['limit' => 0])->assertUnprocessable();
    weaGetCustomers($this->key, ['sort_by' => 'drop table'])->assertUnprocessable();
});

it('lists only legal persons, never private individuals', function () {
    weaCustomer('Company Srl', 1);
    $person = Registry::factory()->create(['name' => 'Mario Rossi']);
    PersonalData::factory()->individual()->for($person, 'personable')->create();

    $response = weaGetCustomers($this->key)->assertOk();

    expect($response->json('pagination.total'))->toBe(1)
        ->and($response->json('items.*.name'))->toBe(['Company Srl']);
});

it('filters by search over the name, the tax data and the contacts', function () {
    $acme = weaCustomer('Acme Srl', 1, [], ['vat_number' => '11111111111']);
    weaCustomer('Beta Spa', 2, [], ['vat_number' => '22222222222']);
    weaCustomerContact($acme, ContactTypeEnum::Email, 'contact@zeta.test');

    $names = fn (string $term) => weaGetCustomers($this->key, ['search' => $term])->assertOk()->json('items.*.name');

    expect($names('acme'))->toBe(['Acme Srl'])
        ->and($names('2222'))->toBe(['Beta Spa'])
        ->and($names('zeta.test'))->toBe(['Acme Srl'])
        ->and($names('nothing'))->toBe([]);
});

it('filters by agreement status, size class, supplier flag, tag and manager', function () {
    $manager = User::factory()->create(['old_id' => 9]);
    $tag = Tag::factory()->create();
    $tag->forceFill(['old_id' => 17])->save();
    $a = weaCustomer('A Srl', 1, ['agreement_status' => AgreementStatusEnum::Negotiating->value, 'size_class' => SizeClassEnum::Micro->value, 'is_supplier' => true]);
    $b = weaCustomer('B Srl', 2, ['agreement_status' => AgreementStatusEnum::Agreed->value, 'size_class' => SizeClassEnum::Large->value]);
    $a->managers()->attach($manager->id, ['position' => 1]);
    CustomFieldValue::create(['entity_type' => 'registries', 'entity_id' => $b->id, 'values' => ['tags' => [$tag->id]]]);

    $names = fn (array $query) => weaGetCustomers($this->key, $query + ['sort_by' => 'id', 'sort_direction' => 'asc'])->assertOk()->json('items.*.name');

    expect($names(['stato_convenzione' => '3']))->toBe(['B Srl'])
        ->and($names(['agreement_status' => '1,3']))->toBe(['A Srl', 'B Srl'])
        ->and($names(['agreement_status' => '2']))->toBe([])
        ->and($names(['classe_dimensionale' => 'micro']))->toBe(['A Srl'])
        ->and($names(['size_class' => 'grande']))->toBe(['B Srl'])
        ->and($names(['is_supplier' => '1']))->toBe(['A Srl'])
        ->and($names(['tags' => '17']))->toBe(['B Srl'])
        ->and($names(['assigned_ids' => '9']))->toBe(['A Srl']);
});

it('sorts by an allowed key in both directions', function () {
    weaCustomer('Bravo', 2);
    weaCustomer('Alfa', 1);
    weaCustomer('Charlie', 3);

    expect(weaGetCustomers($this->key, ['sort' => ['by' => 'name', 'dir' => 'asc']])->json('items.*.name'))->toBe(['Alfa', 'Bravo', 'Charlie'])
        ->and(weaGetCustomers($this->key, ['sort_by' => 'ragione_sociale', 'sort_direction' => 'desc'])->json('items.*.name'))->toBe(['Charlie', 'Bravo', 'Alfa']);
});

it('reads the page without lazy loading or a query per customer', function () {
    foreach (range(1, 8) as $n) {
        $customer = weaCustomer("Customer $n", $n, ['commercial_id' => Referent::factory()->create()->id]);
        weaCustomerContact($customer, ContactTypeEnum::Email, "c$n@test.dev");
    }
    weaGetCustomers($this->key)->assertOk();

    DB::enableQueryLog();
    weaGetCustomers($this->key)->assertOk();
    $few = count(DB::getQueryLog());
    foreach (range(9, 20) as $n) {
        weaCustomer("Customer $n", $n, ['commercial_id' => Referent::factory()->create()->id]);
    }
    DB::flushQueryLog();
    weaGetCustomers($this->key)->assertOk();

    expect(count(DB::getQueryLog()))->toBe($few);
});

it('sorts by a primary contact and by the legal seat street through subqueries and counts the whole list', function () {
    $a = weaCustomer('A Srl', 1);
    $b = weaCustomer('B Srl', 2);
    weaCustomerContact($a, ContactTypeEnum::Email, 'zeta@test.dev');
    weaCustomerContact($b, ContactTypeEnum::Email, 'alfa@test.dev');
    Address::factory()->for($a->personalData, 'addressable')->primary()->create(['site_type' => SiteTypeEnum::LegalSeat->value, 'line1' => 'Via Zeta']);
    Address::factory()->for($b->personalData, 'addressable')->primary()->create(['site_type' => SiteTypeEnum::LegalSeat->value, 'line1' => 'Via Alfa']);

    $byEmail = weaGetCustomers($this->key, ['sort_by' => 'email', 'sort_direction' => 'asc'])->assertOk();

    expect($byEmail->json('items.*.name'))->toBe(['B Srl', 'A Srl'])
        ->and($byEmail->json('pagination.total'))->toBe(2)
        ->and(weaGetCustomers($this->key, ['sort_by' => 'address', 'sort_direction' => 'desc'])->json('items.*.name'))->toBe(['A Srl', 'B Srl']);
});

it('sorts by id with the customers born in qnet-2 last in both directions', function () {
    weaCustomer('Native', null);
    weaCustomer('Two', 2);
    weaCustomer('One', 1);

    expect(weaGetCustomers($this->key, ['sort_by' => 'id', 'sort_direction' => 'asc'])->json('items.*.name'))->toBe(['One', 'Two', 'Native'])
        ->and(weaGetCustomers($this->key, ['sort_by' => 'id', 'sort_direction' => 'desc'])->json('items.*.name'))->toBe(['Two', 'One', 'Native']);
});

it('filters by legacy province id on the legal seat', function () {
    [$country, $naples] = weaItalianGeo();
    $rome = Province::factory()->create(['country_id' => $country->id, 'state_id' => $naples->state_id, 'name' => 'Rome', 'country_code' => 'IT']);
    foreach ([['In Napoli', $naples], ['In Roma', $rome]] as [$name, $province]) {
        $customer = weaCustomer($name, null);
        Address::factory()->for($customer->personalData, 'addressable')->primary()->create([
            'site_type' => SiteTypeEnum::LegalSeat->value, 'province_id' => $province->id, 'country_id' => $country->id,
        ]);
    }

    expect(weaGetCustomers($this->key, ['provinces' => '58'])->json('items.*.name'))->toBe(['In Napoli'])
        ->and(weaGetCustomers($this->key, ['provinces' => '58,80'])->json('pagination.total'))->toBe(2);
});
