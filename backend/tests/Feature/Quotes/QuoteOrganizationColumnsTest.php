<?php

use App\Models\Address;
use App\Models\BusinessFunction;
use App\Models\City;
use App\Models\Company;
use App\Models\CompanySite;
use App\Models\Contract;
use App\Models\OperationalSite;
use App\Models\Opportunity;
use App\Models\OpportunityProductLine;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

/*
 * Spec 0447: Societa', Sede, Sede operativa and Funzione aziendale on the
 * Offerte, Contratti and Commesse grids, visible by default, in the "all" view
 * and in the category views, read off the (row's) offer.
 */
uses(RefreshDatabase::class);

const ORGANIZATION_COLUMN_IDS = ['company', 'company_site', 'operational_site', 'business_function'];

function quoteOrganizationActor(): User
{
    $user = workOrderUserWith(['viewAny']);

    foreach (['contracts.viewAny', 'contracts.viewAll'] as $permission) {
        Permission::findOrCreate($permission);
        $user->givePermissionTo($permission);
    }

    return $user;
}

/**
 * An offer with a company, a company site, an operational site at $line1 and
 * product lines on the given business functions.
 *
 * @param  array<int, string>  $functions
 */
function organizationQuote(string $company, string $site, string $line1, array $functions): Quote
{
    $companyRow = Company::factory()->create(['denomination' => $company]);
    $operationalSite = OperationalSite::factory()->create();
    Address::factory()->primary()->forCity(City::factory()->create())->for($operationalSite, 'addressable')->create(['line1' => $line1]);
    $opportunity = Opportunity::factory()->create();

    foreach ($functions as $function) {
        OpportunityProductLine::factory()->create([
            'opportunity_id' => $opportunity->id,
            // Spec 0446: the line's function is its category's.
            'product_category_id' => ProductCategory::factory()->create([
                'business_function_id' => BusinessFunction::factory()->create(['name' => $function])->id,
            ])->id,
        ]);
    }

    return Quote::factory()->create([
        'opportunity_id' => $opportunity->id,
        'company_id' => $companyRow->id,
        'company_site_id' => CompanySite::factory()->create(['company_id' => $companyRow->id, 'name' => $site])->id,
        'operational_site_id' => $operationalSite->id,
    ]);
}

/**
 * Two rows per domain: `alpha` fully filled, `blank` with an offer carrying none of the four.
 *
 * @return array{alpha: int, blank: int}
 */
function organizationRows(string $domain): array
{
    $alpha = organizationQuote('Alfa SpA', 'Sede Roma', 'Via Alfa 1', ['Formazione', 'Consulenza']);
    $blank = Quote::factory()->create(['company_id' => null, 'company_site_id' => null, 'operational_site_id' => null]);

    return match ($domain) {
        'contracts' => [
            'alpha' => Contract::factory()->create(['quote_id' => $alpha->id])->id,
            'blank' => Contract::factory()->create(['quote_id' => $blank->id])->id,
        ],
        'work-orders' => [
            'alpha' => WorkOrder::factory()->create(['quote_id' => $alpha->id])->id,
            'blank' => WorkOrder::factory()->create(['quote_id' => $blank->id])->id,
        ],
    };
}

/**
 * @param  array<string, mixed>  $body
 * @return array<int, array<string, mixed>>
 */
function organizationGridRows(string $domain, array $body = []): array
{
    return test()->postJson("/api/tables/{$domain}/rows", ['startRow' => 0, 'endRow' => 25, ...$body])
        ->assertOk()
        ->json('items');
}

dataset('quote grids', ['contracts', 'work-orders']);

it('declares the four columns visible by default, in the all view and in a category view', function (string $domain) {
    Sanctum::actingAs(quoteOrganizationActor());
    $root = ProductCategory::factory()->create();

    foreach (['', "?product_category_branch_id={$root->id}"] as $query) {
        $columns = collect($this->getJson("/api/tables/{$domain}/columns{$query}")->assertOk()->json('data.columns'))->keyBy('id');

        foreach (ORGANIZATION_COLUMN_IDS as $id) {
            expect($columns[$id]['visible'])->toBeTrue()
                ->and($columns[$id]['filterType'])->toBe('set')
                ->and($columns[$id]['sortable'])->toBe($id !== 'business_function');
        }
    }
})->with('quote grids');

it('projects the offer company, sites and business functions on each row', function (string $domain) {
    Sanctum::actingAs(quoteOrganizationActor());
    $ids = organizationRows($domain);

    $rows = collect(organizationGridRows($domain))->keyBy('id');
    $alpha = $rows[$ids['alpha']];

    expect($alpha['company']['name'])->toBe('Alfa SpA')
        ->and($alpha['company_site']['name'])->toBe('Sede Roma')
        ->and($alpha['operational_site']['label'])->toStartWith('Via Alfa 1')
        ->and(explode(', ', (string) $alpha['business_function']))->toEqualCanonicalizing(['Formazione', 'Consulenza']);

    foreach (ORGANIZATION_COLUMN_IDS as $id) {
        expect($rows[$ids['blank']][$id])->toBeNull();
    }
})->with('quote grids');

it('filters the four columns by value and by the blank entry', function (string $domain) {
    Sanctum::actingAs(quoteOrganizationActor());
    $ids = organizationRows($domain);
    $filters = ['company' => 'Alfa SpA', 'company_site' => 'Sede Roma', 'operational_site' => 'Via Alfa 1', 'business_function' => 'Consulenza'];

    foreach ($filters as $columnId => $value) {
        $matched = collect(organizationGridRows($domain, ['filterModel' => [$columnId => ['filterType' => 'set', 'values' => [$value]]]]))->pluck('id')->all();
        $blank = collect(organizationGridRows($domain, ['filterModel' => [$columnId => ['filterType' => 'set', 'values' => [null]]]]))->pluck('id')->all();

        expect($matched)->toBe([$ids['alpha']])
            ->and($blank)->toBe([$ids['blank']]);
    }
})->with('quote grids');

it('sorts by company, company site and operational site', function (string $domain) {
    Sanctum::actingAs(quoteOrganizationActor());
    $zeta = organizationQuote('Zeta Srl', 'Sede Zeta', 'Via Zeta 9', []);
    $alpha = organizationQuote('Alfa SpA', 'Sede Alfa', 'Via Alfa 1', []);
    $model = $domain === 'contracts' ? Contract::class : WorkOrder::class;
    $zetaId = $model::factory()->create(['quote_id' => $zeta->id])->id;
    $alphaId = $model::factory()->create(['quote_id' => $alpha->id])->id;

    foreach (['company', 'company_site', 'operational_site'] as $columnId) {
        $ids = collect(organizationGridRows($domain, ['sortModel' => [['colId' => $columnId, 'sort' => 'asc']]]))->pluck('id')->all();

        expect($ids)->toBe([$alphaId, $zetaId]);
    }
})->with('quote grids');

it('offers the distinct values of the filtered rows plus the blank entry', function (string $domain) {
    Sanctum::actingAs(quoteOrganizationActor());
    organizationRows($domain);
    // A quote no row references: its values must not leak into the list.
    organizationQuote('Fuori SpA', 'Sede Fuori', 'Via Fuori 3', ['Esterna']);

    $values = fn (string $columnId): array => $this->postJson("/api/tables/{$domain}/values", ['columnId' => $columnId])->assertOk()->json('data.values');

    expect($values('company'))->toBe([null, 'Alfa SpA'])
        ->and($values('company_site'))->toBe([null, 'Sede Roma'])
        ->and($values('operational_site'))->toBe([null, 'Via Alfa 1'])
        ->and($values('business_function'))->toBe([null, 'Consulenza', 'Formazione']);
})->with('quote grids');

it('adds the business function column to the Offerte grid', function () {
    Sanctum::actingAs(quoteTableUserWith(['viewAny']));
    $quote = organizationQuote('Alfa SpA', 'Sede Roma', 'Via Alfa 1', ['Formazione']);
    $blank = Quote::factory()->create();

    $column = collect($this->getJson('/api/tables/quotes/columns')->assertOk()->json('data.columns'))->firstWhere('id', 'business_function');
    $rows = collect(organizationGridRows('quotes'))->keyBy('id');
    $filtered = collect(organizationGridRows('quotes', ['filterModel' => ['business_function' => ['filterType' => 'set', 'values' => ['Formazione']]]]))->pluck('id')->all();

    expect($column['visible'])->toBeTrue()
        ->and($column['sortable'])->toBeFalse()
        ->and($rows[$quote->id]['business_function'])->toBe('Formazione')
        ->and($rows[$blank->id]['business_function'])->toBeNull()
        ->and($filtered)->toBe([$quote->id])
        ->and($this->postJson('/api/tables/quotes/values', ['columnId' => 'business_function'])->assertOk()->json('data.values'))->toBe([null, 'Formazione']);
});
