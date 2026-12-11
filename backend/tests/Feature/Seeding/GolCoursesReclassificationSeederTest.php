<?php

use App\Models\Opportunity;
use App\Models\OpportunityProductLine;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\WorkOrder;
use Database\Seeders\GolCoursesReclassificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// One-shot: the GOL courses whose offer lines came on the generic "FOR_" product
// get the GOL product of their tariff, and their opportunity the GOL category.

beforeEach(function () {
    $this->oldProjects = ProductCategory::factory()->create(['name' => '[OLD] PROGETTI-']);
    $this->golCategory = ProductCategory::factory()->create(['name' => 'FOR_Classi_GOL']);
    $legacyProduct = fn (int $legacyId, ProductCategory $category): Product => Product::factory()->create([
        'old_source' => GolCoursesReclassificationSeeder::LEGACY_PRODUCT_SOURCE,
        'old_id' => $legacyId,
        'category_id' => $category->id,
    ]);
    $this->generic = $legacyProduct(GolCoursesReclassificationSeeder::GENERIC_PRODUCT_LEGACY_ID, $this->oldProjects);
    $this->golByPrice = collect(GolCoursesReclassificationSeeder::GOL_PRODUCT_BY_UNIT_PRICE)
        ->map(fn (int $legacyId): Product => $legacyProduct($legacyId, $this->golCategory));
});

/**
 * A migrated commessa with one "FOR_" line per unit price on an offer whose
 * opportunity is in the given categories.
 *
 * @param  list<float>  $unitPrices
 * @param  list<ProductCategory>  $opportunityCategories
 * @return array{0: WorkOrder, 1: Opportunity}
 */
function genericCourse(int $legacyId, array $unitPrices, Product $generic, array $opportunityCategories): array
{
    $opportunity = Opportunity::factory()->create();
    foreach ($opportunityCategories as $category) {
        OpportunityProductLine::factory()->create(['opportunity_id' => $opportunity->id, 'product_category_id' => $category->id]);
    }
    $quote = Quote::factory()->create(['opportunity_id' => $opportunity->id]);
    $workOrder = WorkOrder::factory()->create(['old_id' => $legacyId, 'quote_id' => $quote->id]);
    foreach ($unitPrices as $unitPrice) {
        $workOrder->quoteLines()->attach(QuoteLine::factory()->create([
            'quote_id' => $quote->id,
            'product_id' => $generic->id,
            'quantity' => 10,
            'unit_price' => $unitPrice,
            'net_amount' => round(10 * $unitPrice, 2),
            'total_amount' => round(10 * $unitPrice, 2),
        ])->id);
    }

    return [$workOrder, $opportunity];
}

function lineProductsOf(WorkOrder $workOrder): array
{
    return $workOrder->quoteLines()->orderBy('quote_lines.id')->get()
        ->map(fn (QuoteLine $line): array => [$line->product_id, (float) $line->net_amount])
        ->all();
}

function opportunityCategoriesOf(Opportunity $opportunity): array
{
    return $opportunity->productLines()->orderBy('product_category_id')->pluck('product_category_id')->all();
}

it('gives every "FOR_" line the GOL product of its tariff and keeps the amounts', function () {
    [$workOrder] = genericCourse(19329, [131.63, 82.27, 0.90], $this->generic, [$this->oldProjects]);

    $this->seed(GolCoursesReclassificationSeeder::class);

    expect(lineProductsOf($workOrder))->toBe([
        [$this->golByPrice['131.63']->id, 1316.3],
        [$this->golByPrice['82.27']->id, 822.7],
        [$this->golByPrice['0.90']->id, 9.0],
    ]);
});

it('moves the opportunity from "[OLD] PROGETTI-" to the GOL category', function () {
    [, $onlyOld] = genericCourse(19480, [131.63], $this->generic, [$this->oldProjects]);
    [, $both] = genericCourse(17543, [131.63], $this->generic, [$this->oldProjects, $this->golCategory]);

    $this->seed(GolCoursesReclassificationSeeder::class);

    expect(opportunityCategoriesOf($onlyOld))->toBe([$this->golCategory->id])
        ->and(opportunityCategoriesOf($both))->toBe([$this->golCategory->id]);
});

it('leaves a line with another tariff and the commesse outside the list untouched', function () {
    [$listed] = genericCourse(18011, [131.63, 50.00], $this->generic, [$this->oldProjects]);
    [$other, $otherOpportunity] = genericCourse(12080, [131.63], $this->generic, [$this->oldProjects]);

    $this->seed(GolCoursesReclassificationSeeder::class);

    expect(lineProductsOf($listed))->toBe([[$this->golByPrice['131.63']->id, 1316.3], [$this->generic->id, 500.0]])
        ->and(lineProductsOf($other))->toBe([[$this->generic->id, 1316.3]])
        ->and(opportunityCategoriesOf($otherOpportunity))->toBe([$this->oldProjects->id]);
});

it('changes nothing when run again', function () {
    [$workOrder, $opportunity] = genericCourse(20222, [131.63, 0.90], $this->generic, [$this->oldProjects]);

    $this->seed(GolCoursesReclassificationSeeder::class);
    $lines = lineProductsOf($workOrder);
    $this->seed(GolCoursesReclassificationSeeder::class);

    expect(lineProductsOf($workOrder))->toBe($lines)
        ->and(opportunityCategoriesOf($opportunity))->toBe([$this->golCategory->id]);
});
