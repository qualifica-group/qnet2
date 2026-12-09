<?php

use App\Models\BusinessFunction;
use App\Models\Opportunity;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\Registry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

// User request 2026-12-01 (report on OPP_33099): POST /api/request-management
// on an anagrafica that already has a blocking open opportunity no longer
// answers 422 — the offers are added to that opportunity, which the operator
// may not even see. RequestOpportunityAttacher.

uses(RefreshDatabase::class);

if (! function_exists('attachCategory')) {
    /**
     * @param  array<string, mixed>  $attributes
     */
    function attachCategory(array $attributes = []): ProductCategory
    {
        return ProductCategory::factory()->create([
            'business_function_id' => BusinessFunction::factory()->create()->id,
            ...$attributes,
        ]);
    }
}

if (! function_exists('openOpportunityOn')) {
    /**
     * An open opportunity of $registry covering $category, worked by somebody else.
     *
     * @param  array<string, mixed>  $attributes
     */
    function openOpportunityOn(Registry $registry, ProductCategory $category, array $attributes = []): Opportunity
    {
        $opportunity = Opportunity::factory()->create(['registry_id' => $registry->id, ...$attributes]);
        $opportunity->productLines()->create([
            'business_function_id' => $category->business_function_id,
            'product_category_id' => $category->id,
        ]);
        $opportunity->managers()->attach(User::factory()->create()->id, ['position' => 1]);

        return $opportunity;
    }
}

if (! function_exists('attachRequestPayload')) {
    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    function attachRequestPayload(Registry $registry, ProductCategory $category, array $extra = []): array
    {
        return [
            'registry_id' => $registry->id,
            'product_lines' => [['business_function_id' => $category->business_function_id, 'product_category_id' => $category->id]],
            'source_id' => aSourceId(),
            ...$extra,
        ];
    }
}

it('adds the offer to the open opportunity instead of refusing, and appends the request category', function () {
    $actor = requestManagementCreatorWith(['create']);
    $registry = Registry::factory()->create();
    $existingCategory = attachCategory();
    $requestCategory = attachCategory();
    $open = openOpportunityOn($registry, $existingCategory);
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/request-management', attachRequestPayload($registry, $requestCategory))
        ->assertCreated();

    $quote = Quote::findOrFail($response->json('data.id'));
    $open->refresh();
    expect(Opportunity::count())->toBe(1)
        ->and($quote->opportunity_id)->toBe($open->id)
        ->and($open->productLines()->pluck('product_category_id')->sort()->values()->all())
        ->toBe(collect([$existingCategory->id, $requestCategory->id])->sort()->values()->all())
        ->and($response->json('data.attached_opportunity'))->toBe(['id' => $open->id, 'name' => $open->name]);
});

it('promotes the creating operator onto the opportunity team, so they can see it', function () {
    $actor = requestManagementCreatorWith(['create']);
    $registry = Registry::factory()->create();
    $category = attachCategory();
    $open = openOpportunityOn($registry, $category);
    Sanctum::actingAs($actor);

    $this->postJson('/api/request-management', attachRequestPayload($registry, $category))->assertCreated();

    expect($open->managers()->pluck('users.id')->all())->toContain($actor->id);
});

it('does not duplicate a category the opportunity already covers', function () {
    $actor = requestManagementCreatorWith(['create']);
    $registry = Registry::factory()->create();
    $category = attachCategory();
    $open = openOpportunityOn($registry, $category);
    Sanctum::actingAs($actor);

    $this->postJson('/api/request-management', attachRequestPayload($registry, $category))->assertCreated();

    expect($open->productLines()->count())->toBe(1)
        ->and(Quote::where('opportunity_id', $open->id)->count())->toBe(1);
});

it('fills only the opportunity fields that are still empty', function () {
    $actor = requestManagementCreatorWith(['create']);
    $registry = Registry::factory()->create();
    $category = attachCategory();
    $open = openOpportunityOn($registry, $category, ['general_notes' => 'Note originali', 'estimated_value' => null]);
    Sanctum::actingAs($actor);

    $this->postJson('/api/request-management', attachRequestPayload($registry, $category, [
        'general_notes' => 'Note della richiesta',
        'estimated_value' => 1500,
    ]))->assertCreated();

    $open->refresh();
    expect($open->general_notes)->toBe('Note originali')
        ->and((float) $open->estimated_value)->toBe(1500.0);
});

it('still creates a new opportunity when the anagrafica has no open one', function () {
    $actor = requestManagementCreatorWith(['create']);
    $registry = Registry::factory()->create();
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/request-management', attachRequestPayload($registry, attachCategory()))
        ->assertCreated();

    expect(Opportunity::where('registry_id', $registry->id)->count())->toBe(1)
        ->and($response->json('data.attached_opportunity'))->toBeNull();
});

it('creates a new opportunity beside the open one when the request category allows several', function () {
    $actor = requestManagementCreatorWith(['create']);
    $registry = Registry::factory()->create();
    $open = openOpportunityOn($registry, attachCategory());
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/request-management', attachRequestPayload($registry, attachCategory(['multiple_open_opportunities' => true])))
        ->assertCreated();

    expect(Quote::findOrFail($response->json('data.id'))->opportunity_id)->not->toBe($open->id)
        ->and($response->json('data.attached_opportunity'))->toBeNull();
});

it('keeps refusing when the open opportunity accepts a single offer and already has one', function () {
    $actor = requestManagementCreatorWith(['create']);
    $registry = Registry::factory()->create();
    $category = attachCategory(['single_quote_per_opportunity' => true]);
    $open = openOpportunityOn($registry, $category);
    Quote::factory()->create(['opportunity_id' => $open->id]);
    $quotesBefore = Quote::count();
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/request-management', attachRequestPayload($registry, $category))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['registry_id', 'existing_opportunity_id']);

    expect($response->json('errors.existing_opportunity_id'))->toBe([(string) $open->id])
        ->and(Quote::count())->toBe($quotesBefore)
        ->and($open->productLines()->count())->toBe(1);
});

it('keeps refusing when the merged lines would break the single management mode', function () {
    $actor = requestManagementCreatorWith(['create']);
    $registry = Registry::factory()->create();
    $open = openOpportunityOn($registry, attachCategory(['management_mode' => 'single']));
    Sanctum::actingAs($actor);

    $this->postJson('/api/request-management', attachRequestPayload($registry, attachCategory()))
        ->assertStatus(422)
        ->assertJsonValidationErrors('registry_id');

    expect($open->productLines()->count())->toBe(1)
        ->and(Quote::count())->toBe(0);
});
