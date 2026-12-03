<?php

use App\Models\BusinessFunction;
use App\Models\Opportunity;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\Registry;
use App\Services\Quotes\QuoteRootScope;
use App\Services\RequestManagement\RequestProductLineWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

// Bug 2026-12-02 (S.m.costruzioni, OPP_31718): an unbound offer read and
// replaced ALL the product lines of its opportunity, the bound offer attached
// beside it included, so the two offers kept overwriting each other's lines.
// UnboundSiblingQuoteBinder + quotes:bind-unbound-siblings.

uses(RefreshDatabase::class);

if (! function_exists('siblingCategory')) {
    function siblingCategory(?ProductCategory $parent = null): ProductCategory
    {
        return ProductCategory::factory()->create([
            'business_function_id' => BusinessFunction::factory()->create()->id,
            'parent_id' => $parent?->id,
        ]);
    }
}

if (! function_exists('opportunityWithUnboundOffer')) {
    /**
     * An open opportunity of $registry on $category, with one unbound offer.
     *
     * @return array{0: Opportunity, 1: Quote}
     */
    function opportunityWithUnboundOffer(Registry $registry, ProductCategory $category): array
    {
        $opportunity = Opportunity::factory()->create(['registry_id' => $registry->id]);
        $opportunity->productLines()->create([
            'business_function_id' => $category->business_function_id,
            'product_category_id' => $category->id,
        ]);
        $quote = Quote::factory()->create(['opportunity_id' => $opportunity->id]);

        return [$opportunity, $quote];
    }
}

if (! function_exists('siblingRequestPayload')) {
    /**
     * @return array<string, mixed>
     */
    function siblingRequestPayload(Registry $registry, ProductCategory $category): array
    {
        return [
            'registry_id' => $registry->id,
            'product_lines' => [['business_function_id' => $category->business_function_id, 'product_category_id' => $category->id]],
            'source_id' => aSourceId(),
        ];
    }
}

it('binds the unbound offer to its own root when a request of another root is attached', function () {
    $registry = Registry::factory()->create();
    $soa = siblingCategory();
    $tenders = siblingCategory();
    [$opportunity, $oldQuote] = opportunityWithUnboundOffer($registry, $soa);
    Sanctum::actingAs(requestManagementCreatorWith(['create']));

    $newQuoteId = $this->postJson('/api/request-management', siblingRequestPayload($registry, $tenders))
        ->assertCreated()
        ->json('data.id');

    $rootScope = app(QuoteRootScope::class);
    expect($oldQuote->refresh()->root_product_category_id)->toBe($soa->id)
        ->and($rootScope->linesOf($oldQuote)->pluck('product_category_id')->all())->toBe([$soa->id])
        ->and($rootScope->linesOf(Quote::findOrFail($newQuoteId))->pluck('product_category_id')->all())->toBe([$tenders->id]);
});

it('leaves the sibling offer lines untouched when the old offer edits its own', function () {
    $registry = Registry::factory()->create();
    $soa = siblingCategory();
    $soaChild = siblingCategory($soa);
    $tenders = siblingCategory();
    [$opportunity, $oldQuote] = opportunityWithUnboundOffer($registry, $soa);
    Sanctum::actingAs(requestManagementCreatorWith(['create']));
    $this->postJson('/api/request-management', siblingRequestPayload($registry, $tenders))->assertCreated();
    $changed = [];
    $old = [];

    // The very call RequestManagementService makes for the old offer's panel save.
    app(RequestProductLineWriter::class)->apply(
        $opportunity->refresh(),
        [['business_function_id' => $soaChild->business_function_id, 'product_category_id' => $soaChild->id]],
        $changed,
        $old,
        $oldQuote->refresh()->root_product_category_id,
    );

    expect($opportunity->productLines()->pluck('product_category_id')->sort()->values()->all())
        ->toBe(collect([$soaChild->id, $tenders->id])->sort()->values()->all());
});

it('keeps the old offer unbound when the attached request is on the same root', function () {
    $registry = Registry::factory()->create();
    $soa = siblingCategory();
    [, $oldQuote] = opportunityWithUnboundOffer($registry, $soa);
    Sanctum::actingAs(requestManagementCreatorWith(['create']));

    $this->postJson('/api/request-management', siblingRequestPayload($registry, siblingCategory($soa)))->assertCreated();

    expect($oldQuote->refresh()->root_product_category_id)->toBeNull();
});

it('repairs an opportunity already mixing bound and unbound offers, and previews first', function () {
    $soa = siblingCategory();
    $tenders = siblingCategory();
    [$opportunity, $oldQuote] = opportunityWithUnboundOffer(Registry::factory()->create(), $soa);
    $opportunity->productLines()->create([
        'business_function_id' => $tenders->business_function_id,
        'product_category_id' => $tenders->id,
    ]);
    $bound = Quote::factory()->create(['opportunity_id' => $opportunity->id]);
    $bound->root_product_category_id = $tenders->id;
    $bound->save();

    $this->artisan('quotes:bind-unbound-siblings', ['--dry-run' => true])
        ->expectsOutputToContain('1 offer(s) would be bound.')
        ->assertSuccessful();
    expect($oldQuote->refresh()->root_product_category_id)->toBeNull();

    $this->artisan('quotes:bind-unbound-siblings')
        ->expectsOutputToContain('1 offer(s) bound.')
        ->assertSuccessful();
    expect($oldQuote->refresh()->root_product_category_id)->toBe($soa->id);

    $this->artisan('quotes:bind-unbound-siblings')
        ->expectsOutputToContain('0 offer(s) bound.')
        ->assertSuccessful();
});
