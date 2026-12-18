<?php

use App\Enums\QuoteLineType;
use App\Migrations\Sources\ProductsSource;
use App\Models\BusinessFunction;
use App\Models\OpportunityProductLine;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\QuoteLine;
use App\Models\WorkOrder;
use App\Services\Wea\Orders\ServiceCodeResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Spec 0464, D-10/D-11/D-12/D-19: the WeA service code of a product and the
 * `filter_service` constraint on the commesse.
 */
function weaCategory(string $name, ?ProductCategory $parent = null): ProductCategory
{
    return ProductCategory::factory()->create(['name' => $name, 'parent_id' => $parent?->id]);
}

function weaLegacyProduct(?int $code, ProductCategory $category): Product
{
    $product = Product::factory()->create(['category_id' => $category->id]);
    $product->forceFill(['old_id' => $product->id, 'old_source' => ProductsSource::OLD_SOURCE, 'legacy_service_code' => $code])->save();

    return $product;
}

function weaWorkOrderSelling(Product $product, QuoteLineType $type = QuoteLineType::Revenue): WorkOrder
{
    $line = QuoteLine::factory()->create(['product_id' => $product->id, 'line_type' => $type]);
    $workOrder = WorkOrder::factory()->create(['quote_id' => $line->quote_id]);
    $workOrder->quoteLines()->attach($line->id);

    return $workOrder;
}

/**
 * @return list<int>
 */
function weaWorkOrderIdsWithCode(int $code): array
{
    $query = WorkOrder::query();
    app(ServiceCodeResolver::class)->constrain($query->getQuery(), $code);

    return $query->orderBy('id')->pluck('id')->all();
}

it('gives a legacy product its own legacy code, whatever its category', function () {
    $iso = weaCategory('ISO');
    $resolver = app(ServiceCodeResolver::class);

    expect($resolver->codeOf(ProductsSource::OLD_SOURCE, 12, $iso->id))->toBe(12)
        ->and($resolver->codeOf(ProductsSource::OLD_SOURCE, null, $iso->id))->toBeNull();
});

it('gives a native product the code of the nearest listed category, the most specific first', function () {
    $training = weaCategory('Formazione');
    $gol = weaCategory('GOL - Campania', weaCategory('GOL', $training));
    $selfFunded = weaCategory('Autofinanziato - Lazio', weaCategory('Autofinanziato', $training));
    $design = weaCategory('Progettazione interna', weaCategory('Progettazione'));
    $resolver = app(ServiceCodeResolver::class);

    expect($resolver->codeOf(null, null, $gol->id))->toBe(16)
        ->and($resolver->codeOf(null, null, $selfFunded->id))->toBe(15)
        ->and($resolver->codeOf(null, null, $design->id))->toBeNull()
        ->and($resolver->codeOf(null, null, null))->toBeNull();
});

it('keeps the commesse with a revenue line of that code, legacy or native', function () {
    $iso = weaCategory('ISO');
    $legacyIso = weaWorkOrderSelling(weaLegacyProduct(2, weaCategory('[OLD] ISO')));
    $nativeIso = weaWorkOrderSelling(Product::factory()->create(['category_id' => weaCategory('ISO - Consulenza', $iso)->id]));
    $legacyInNativeIsoCategory = weaWorkOrderSelling(weaLegacyProduct(4, $iso));
    $costLineOnly = weaWorkOrderSelling(Product::factory()->create(['category_id' => $iso->id]), QuoteLineType::Cost);

    expect(weaWorkOrderIdsWithCode(2))->toBe([$legacyIso->id, $nativeIso->id])
        ->and(weaWorkOrderIdsWithCode(4))->toBe([$legacyInNativeIsoCategory->id])
        ->and(weaWorkOrderIdsWithCode(3))->toBe([])
        ->and($costLineOnly->id)->not->toBeIn(weaWorkOrderIdsWithCode(2));
});

/** A category whose business function has that qnet-2 name. */
function weaFunctionCategory(string $functionName): ProductCategory
{
    $function = BusinessFunction::query()->firstWhere('name', $functionName) ?? BusinessFunction::factory()->create(['name' => $functionName]);

    return ProductCategory::factory()->create(['business_function_id' => $function->id]);
}

/** A commessa whose only revenue line has a legacy product of the code, its opportunity on the business functions. */
function weaUncodedWorkOrder(?int $code, string ...$functionNames): WorkOrder
{
    $workOrder = weaWorkOrderSelling(weaLegacyProduct($code, weaCategory('No categoria')));

    foreach ($functionNames as $name) {
        OpportunityProductLine::factory()->create([
            'opportunity_id' => $workOrder->quote->opportunity_id,
            'product_category_id' => weaFunctionCategory($name)->id,
        ]);
    }

    return $workOrder;
}

it('puts a commessa with no revenue line of a filter code under the codes of its business functions', function () {
    $withdrawn = weaUncodedWorkOrder(null, 'Avvalimenti', 'No funzione aziendale');
    $noSpec = weaUncodedWorkOrder(0, 'Privacy');
    $projects = weaUncodedWorkOrder(14, 'Gare');
    $twoFunctions = weaUncodedWorkOrder(0, 'ISO', 'Accreditamenti');

    expect(weaWorkOrderIdsWithCode(5))->toBe([$withdrawn->id])
        ->and(weaWorkOrderIdsWithCode(6))->toBe([$noSpec->id])
        ->and(weaWorkOrderIdsWithCode(12))->toBe([$projects->id])
        ->and(weaWorkOrderIdsWithCode(2))->toBe([$twoFunctions->id])
        ->and(weaWorkOrderIdsWithCode(13))->toBe([$twoFunctions->id])
        ->and(weaWorkOrderIdsWithCode(1))->toBe([]);
});

it('puts under ALTRO a commessa with no filter code whose business functions are not listed', function () {
    $management = weaUncodedWorkOrder(0, 'Direzione Generale', 'No funzione aziendale');
    $noFunction = weaUncodedWorkOrder(null);
    $legacyOther = weaWorkOrderSelling(weaLegacyProduct(1, weaCategory('[OLD] ALTRO')));

    expect(weaWorkOrderIdsWithCode(1))->toBe([$management->id, $noFunction->id, $legacyOther->id])
        ->and(weaWorkOrderIdsWithCode(2))->toBe([]);
});

it('keeps a commessa with a coded revenue line only under the codes of its lines', function () {
    $iso = weaUncodedWorkOrder(2, 'Avvalimenti');

    expect(weaWorkOrderIdsWithCode(2))->toBe([$iso->id])
        ->and(weaWorkOrderIdsWithCode(5))->toBe([])
        ->and(weaWorkOrderIdsWithCode(1))->toBe([]);
});

it('reads the business functions of its own rows for a commessa born without an offer', function () {
    $standalone = WorkOrder::factory()->create(['quote_id' => null]);
    $standalone->forceFill(['is_standalone' => true])->save();
    $standalone->productLines()->create(['product_category_id' => weaFunctionCategory('Sicurezza')->id]);

    expect(weaWorkOrderIdsWithCode(4))->toBe([$standalone->id])
        ->and(weaWorkOrderIdsWithCode(1))->toBe([]);
});
