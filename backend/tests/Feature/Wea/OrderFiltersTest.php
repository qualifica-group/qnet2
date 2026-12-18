<?php

use App\Migrations\Sources\ProductsSource;
use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\Company;
use App\Models\CompanySite;
use App\Models\OperationalSite;
use App\Models\Product;
use App\Models\User;
use App\Services\Wea\Orders\OrderDecimal;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/../../Helpers/WeaHelpers.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    [, $this->key] = createApiClientWithKey();
});

/** @param  array<string, mixed>  $query  @return list<int> the legacy ids of the page */
function weaFilterIds(string $key, array $query): array
{
    return array_column(weaOrdGet($key, $query)->assertOk()->json('items'), 'id');
}

// D-7
it('filters by the legacy id of the user in charge or taking part', function () {
    $in = weaOrdOrder(5001);
    $out = weaOrdOrder(5002);
    $boss = User::factory()->create(['old_id' => 91]);
    $member = User::factory()->create(['old_id' => 92]);
    $in->supervisors()->attach($boss->id);
    $out->participants()->attach($member->id, ['position' => 0]);

    expect(weaFilterIds($this->key, ['filter_user' => 91]))->toBe([5001])
        ->and(weaFilterIds($this->key, ['filter_user' => 92]))->toBe([5002])
        ->and(weaFilterIds($this->key, ['filter_user' => 93]))->toBe([]);
});

// D-7
it('filters by company, business unit and operational site through the offer', function () {
    $a = weaOrdOrder(5001);
    weaOrdOrder(5002);
    $company = Company::factory()->create(['old_id' => 11]);
    $site = CompanySite::factory()->create(['company_id' => $company->id, 'old_id' => 21]);
    $operational = OperationalSite::factory()->create(['old_id' => 31]);
    $a->quote->forceFill(['company_id' => $company->id, 'company_site_id' => $site->id, 'operational_site_id' => $operational->id])->save();

    foreach (['societa_aziendale_id' => 11, 'business_unit_id' => 21, 'sede_operativa_id' => 31] as $filter => $legacyId) {
        expect(weaFilterIds($this->key, [$filter => $legacyId]))->toBe([5001])
            ->and(weaFilterIds($this->key, [$filter => $legacyId + 1]))->toBe([]);
    }
});

// D-7
it('filters by the consultancy status of the attribute and finds nothing when no such attribute exists', function () {
    $order = weaOrdOrder(5001);
    weaOrdOrder(5002);

    expect(weaFilterIds($this->key, ['filter_status_consulenza' => '10']))->toBe([]);

    $attribute = Attribute::factory()->create(['code' => 'stato_consulenza_1', 'type' => 'enum']);
    AttributeOption::factory()->create(['attribute_id' => $attribute->id, 'value' => '10', 'label' => 'Done']);
    $order->forceFill(['attribute_values' => ['stato_consulenza_1' => '10']])->save();

    expect(weaFilterIds($this->key, ['filter_status_consulenza' => '10']))->toBe([5001])
        ->and(weaFilterIds($this->key, ['filter_status_consulenza' => '11']))->toBe([])
        ->and(weaOrdGet($this->key)->json('items.1.stato_consulenza_label'))->toBe('Done');
});

// D-7
it('keeps the whole month in the month filter, first and last day included', function () {
    $year = now()->year;
    weaOrdOrder(5001, ['start_date' => "{$year}-02-01"]);
    weaOrdOrder(5002, ['start_date' => "{$year}-02-".now()->setYear($year)->setMonth(2)->daysInMonth]);
    weaOrdOrder(5003, ['start_date' => "{$year}-03-01"]);
    weaOrdOrder(5004, ['start_date' => "{$year}-01-31"]);

    expect(weaFilterIds($this->key, ['month' => 2]))->toBe([5002, 5001]);
});

// D-10
it('lists a commessa with two services under both codes and sums every line in its totals', function () {
    $order = weaOrdOrder(5001);
    foreach ([4 => 100, 5 => 50] as $code => $price) {
        $product = Product::factory()->create();
        $product->forceFill(['old_source' => ProductsSource::OLD_SOURCE, 'old_id' => $product->id, 'legacy_service_code' => $code])->save();
        weaOrdLine($order, 'consultancy', 1, $price, $product);
    }

    foreach ([4, 5] as $code) {
        $response = weaOrdGet($this->key, ['filter_service' => $code])->assertOk();

        expect(array_column($response->json('items'), 'id'))->toBe([5001])
            ->and($response->json('pagination.total'))->toBe(1)
            ->and($response->json('items.0.ricavi_stimati'))->toBe('150.000000000');
    }

    expect(weaFilterIds($this->key, ['filter_service' => 6]))->toBe([]);
});

// D-19
it('accepts only the legacy filter codes, 14 PROGETTI excluded', function () {
    weaOrdGet($this->key, ['filter_service' => '14'])->assertUnprocessable();
    weaOrdGet($this->key, ['filter_service' => '18'])->assertOk();
});

// D-3
it('rounds half away from zero to the scale of the key', function () {
    expect(OrderDecimal::fixed('1.005', 2))->toBe('1.01')
        ->and(OrderDecimal::fixed('1.004999', 2))->toBe('1.00')
        ->and(OrderDecimal::fixed('-1.005', 2))->toBe('-1.01')
        ->and(OrderDecimal::fixed('-0.004', 2))->toBe('0.00')
        ->and(OrderDecimal::fixed('2', 4))->toBe('2.0000');
});

// D-3
it('writes floats and exponent strings as plain decimals bcmath accepts', function () {
    expect(OrderDecimal::text(1.0E+25))->toBe('10000000000000000905969664')
        ->and(OrderDecimal::text('1.5E+3'))->toBe('1500')
        ->and(OrderDecimal::text(0.00000001))->toBe('0.00000001')
        ->and(OrderDecimal::text(33848.08))->toBe('33848.08')
        ->and(OrderDecimal::text(null))->toBe('0')
        ->and(bcadd(OrderDecimal::text(1.0E+25), '1', 2))->toBe('10000000000000000905969665.00');
});
