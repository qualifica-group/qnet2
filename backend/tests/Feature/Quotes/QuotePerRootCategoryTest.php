<?php

declare(strict_types=1);

use App\Enums\AttributeContext;
use App\Enums\QuoteLineType;
use App\Models\Attribute;
use App\Models\BusinessFunction;
use App\Models\Opportunity;
use App\Models\OpportunityProductLine;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\Reward;
use App\Models\RewardType;
use App\Models\User;
use App\Services\QuoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

// Spec 0437: the Offerte creation channels create one offer per root product
// category ("categoria madre"), as Gestione Richieste does (spec 0411); an
// existing offer's rows stay under the roots it already has.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $function = BusinessFunction::factory()->create();

    foreach (['iso' => 'ISO', 'tender' => 'Gare'] as $key => $name) {
        $root = ProductCategory::factory()->create(['name' => $name, 'business_function_id' => $function->id]);
        $child = ProductCategory::factory()->childOf($root)->create(['business_function_id' => $function->id]);
        $root->attributes()->attach(Attribute::factory()->create(['code' => "{$key}_field", 'type' => 'text'])->id, [
            'is_required' => false, 'sort_order' => 0, 'context' => AttributeContext::Quote->value,
        ]);
        $this->{$key.'Root'} = $root;
        $this->{$key.'Child'} = $child;
        $this->{$key.'Product'} = Product::factory()->create(['category_id' => $child->id]);
        $this->{$key.'OtherProduct'} = Product::factory()->create(['category_id' => $child->id]);
    }

    $this->opportunity = Opportunity::factory()->create();

    foreach ([$this->isoChild, $this->tenderChild] as $child) {
        OpportunityProductLine::factory()->create([
            'opportunity_id' => $this->opportunity->id,
            'business_function_id' => $function->id,
            'product_category_id' => $child->id,
        ]);
    }
});

if (! function_exists('perRootActor')) {
    function perRootActor(array $extra = []): User
    {
        $user = User::factory()->create();

        foreach (['viewAny', 'view', 'create', 'update', 'viewAll', 'viewCosts'] as $ability) {
            $user->givePermissionTo(Permission::findOrCreate("quotes.{$ability}", 'web'));
        }

        foreach ($extra as $ability) {
            $user->givePermissionTo(Permission::findOrCreate($ability, 'web'));
        }

        return $user;
    }
}

if (! function_exists('perRootRow')) {
    /**
     * @return array<string, int>
     */
    function perRootRow(Product $product, int $price = 10): array
    {
        return ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => $price];
    }
}

it('AC-001: rows of two roots create two bound offers, each with its own rows', function () {
    Sanctum::actingAs(perRootActor());

    $response = $this->postJson('/api/quotes', [
        'opportunity_id' => $this->opportunity->id,
        'offer_lines' => [perRootRow($this->isoProduct), perRootRow($this->tenderProduct), perRootRow($this->isoOtherProduct)],
    ])->assertCreated();

    $ids = $response->json('data.created_quote_ids');
    expect($ids)->toHaveCount(2)->and($response->json('data.id'))->toBe($ids[0]);

    [$iso, $tender] = array_map(fn (int $id): Quote => Quote::with('offerLines')->findOrFail($id), $ids);
    expect($iso->root_product_category_id)->toBe($this->isoRoot->id)
        ->and($iso->offerLines->pluck('product_id')->all())->toBe([$this->isoProduct->id, $this->isoOtherProduct->id])
        ->and($tender->root_product_category_id)->toBe($this->tenderRoot->id)
        ->and($tender->offerLines->pluck('product_id')->all())->toBe([$this->tenderProduct->id]);
});

it('AC-002: rows of one root create one offer bound to it', function () {
    Sanctum::actingAs(perRootActor());

    $response = $this->postJson('/api/quotes', [
        'opportunity_id' => $this->opportunity->id,
        'offer_lines' => [perRootRow($this->tenderProduct)],
    ])->assertCreated();

    expect($response->json('data.created_quote_ids'))->toBe([$response->json('data.id')])
        ->and(Quote::findOrFail($response->json('data.id'))->root_product_category_id)->toBe($this->tenderRoot->id);
});

it('AC-003: a linked cost row follows its offer row, a generic one stays on the first offer', function () {
    Sanctum::actingAs(perRootActor());
    $linkedCost = Product::factory()->create();
    $genericCost = Product::factory()->create();

    $ids = $this->postJson('/api/quotes', [
        'opportunity_id' => $this->opportunity->id,
        'offer_lines' => [perRootRow($this->isoProduct), perRootRow($this->tenderProduct)],
        'cost_lines' => [
            [...perRootRow($genericCost, 3)],
            [...perRootRow($linkedCost, 4), 'offer_line_index' => 1],
        ],
    ])->assertCreated()->json('data.created_quote_ids');

    $iso = Quote::with('costLines')->findOrFail($ids[0]);
    $tender = Quote::with(['costLines', 'offerLines'])->findOrFail($ids[1]);

    expect($iso->costLines->pluck('product_id')->all())->toBe([$genericCost->id])
        ->and($tender->costLines->pluck('product_id')->all())->toBe([$linkedCost->id])
        ->and($tender->costLines->first()->offer_line_id)->toBe($tender->offerLines->first()->id);
});

it('AC-004: the manual code and the rewards go to the first offer only', function () {
    $reporter = Referent::factory()->create();
    $type = RewardType::factory()->create();
    Sanctum::actingAs(perRootActor());

    $ids = $this->postJson('/api/quotes', [
        'opportunity_id' => $this->opportunity->id,
        'code' => 'OFF-MANUALE',
        'reporter_id' => $reporter->id,
        'rewards' => [['reward_type_id' => $type->id]],
        'offer_lines' => [perRootRow($this->isoProduct), perRootRow($this->tenderProduct)],
    ])->assertCreated()->json('data.created_quote_ids');

    expect(Quote::findOrFail($ids[0])->code)->toBe('OFF-MANUALE')
        ->and(Quote::findOrFail($ids[1])->code)->toStartWith('QUO-')
        ->and(Reward::query()->pluck('source_id')->all())->toBe([$ids[0]]);
});

it('AC-005: the extra fields are split by root', function () {
    Sanctum::actingAs(perRootActor());

    $ids = $this->postJson('/api/quotes', [
        'opportunity_id' => $this->opportunity->id,
        'offer_lines' => [perRootRow($this->isoProduct), perRootRow($this->tenderProduct)],
        'attribute_values' => ['iso_field' => 'a', 'tender_field' => 'b'],
    ])->assertCreated()->json('data.created_quote_ids');

    expect(Quote::findOrFail($ids[0])->attribute_values)->toBe(['iso_field' => 'a'])
        ->and(Quote::findOrFail($ids[1])->attribute_values)->toBe(['tender_field' => 'b']);
});

it('AC-005: a code no offer resolves is still a 422 and nothing is created', function () {
    Sanctum::actingAs(perRootActor());

    $this->postJson('/api/quotes', [
        'opportunity_id' => $this->opportunity->id,
        'offer_lines' => [perRootRow($this->isoProduct), perRootRow($this->tenderProduct)],
        'attribute_values' => ['unknown_field' => 'x'],
    ])->assertUnprocessable()->assertJsonValidationErrors('attribute_values.unknown_field');

    expect(Quote::count())->toBe(0);
});

it('AC-006: a refusal on a row of the second offer is reported on the submitted index', function () {
    Sanctum::actingAs(perRootActor());
    $orphanCost = Product::factory()->create();

    // The second offer (Gare) is refused on its own row 0, which is submitted row 2.
    $first = Quote::factory()->create(['opportunity_id' => $this->opportunity->id]);
    $this->mock(QuoteService::class, function ($mock) use ($first): void {
        $mock->shouldReceive('create')->once()->andReturn($first);
        $mock->shouldReceive('create')->once()->andThrow(ValidationException::withMessages(['offer_lines.0.product_id' => ['refused']]));
    });

    $this->postJson('/api/quotes', [
        'opportunity_id' => $this->opportunity->id,
        'offer_lines' => [perRootRow($this->isoProduct), perRootRow($this->isoOtherProduct), perRootRow($this->tenderProduct)],
        'cost_lines' => [perRootRow($orphanCost)],
    ])->assertUnprocessable()->assertJsonValidationErrors('offer_lines.2.product_id');
});

it('AC-007: with a new opportunity on two roots, one offer per root even when the rows are of one root', function () {
    Sanctum::actingAs(perRootActor(['opportunities.create', 'opportunities.viewAll']));

    $response = $this->postJson('/api/quotes/with-opportunity', [
        'opportunity' => [
            'registry_id' => Registry::factory()->create()->id,
            'product_lines' => [
                ['business_function_id' => $this->isoChild->business_function_id, 'product_category_id' => $this->isoChild->id],
                ['business_function_id' => $this->tenderChild->business_function_id, 'product_category_id' => $this->tenderChild->id],
            ],
        ],
        'quote' => ['offer_lines' => [perRootRow($this->tenderProduct)]],
    ])->assertCreated();

    $ids = $response->json('data.created_quote_ids');
    expect($ids)->toHaveCount(2);

    [$iso, $tender] = array_map(fn (int $id): Quote => Quote::with('offerLines')->findOrFail($id), $ids);
    expect($iso->root_product_category_id)->toBe($this->isoRoot->id)
        ->and($iso->offerLines)->toHaveCount(0)
        ->and($tender->root_product_category_id)->toBe($this->tenderRoot->id)
        ->and($tender->offerLines->pluck('product_id')->all())->toBe([$this->tenderProduct->id])
        ->and($iso->opportunity_id)->toBe($tender->opportunity_id);
});

it('AC-008: form-context returns the roots a creation would split into', function () {
    Sanctum::actingAs(perRootActor());

    $existing = $this->postJson('/api/quotes/form-context', [
        'opportunity_id' => $this->opportunity->id,
        'offer_lines' => [perRootRow($this->tenderProduct), perRootRow($this->isoProduct)],
    ])->assertOk();

    expect($existing->json('data.split_roots'))->toBe([
        ['id' => $this->tenderRoot->id, 'name' => 'Gare'],
        ['id' => $this->isoRoot->id, 'name' => 'ISO'],
    ]);

    $single = $this->postJson('/api/quotes/form-context', [
        'opportunity_id' => $this->opportunity->id,
        'offer_lines' => [perRootRow($this->isoProduct)],
    ])->assertOk();

    // One root: one offer, and only that root's opportunity lines bring fields.
    expect($single->json('data.split_roots'))->toBe([['id' => $this->isoRoot->id, 'name' => 'ISO']])
        ->and(collect($single->json('data.applicable_attributes'))->pluck('code')->all())->toBe(['iso_field']);

    $newOpportunity = $this->postJson('/api/quotes/form-context', [
        'product_category_ids' => [$this->isoChild->id, $this->tenderChild->id],
    ])->assertOk();

    expect(array_column($newOpportunity->json('data.split_roots'), 'id'))->toBe([$this->isoRoot->id, $this->tenderRoot->id]);
});

it('AC-008: form-context of an edited offer never splits', function () {
    Sanctum::actingAs(perRootActor());
    $quote = Quote::factory()->create(['opportunity_id' => $this->opportunity->id]);

    $this->postJson('/api/quotes/form-context', [
        'opportunity_id' => $this->opportunity->id,
        'quote_id' => $quote->id,
        'offer_lines' => [perRootRow($this->tenderProduct), perRootRow($this->isoProduct)],
    ])->assertOk()->assertJsonPath('data.split_roots', []);
});

it('AC-009: an unbound offer with ISO rows accepts another ISO product and refuses a Gare one', function () {
    Sanctum::actingAs(perRootActor());
    $quote = Quote::factory()->create(['opportunity_id' => $this->opportunity->id]);
    QuoteLine::factory()->create(['quote_id' => $quote->id, 'product_id' => $this->isoProduct->id, 'line_type' => QuoteLineType::Revenue]);

    $this->patchJson("/api/quotes/{$quote->id}", ['offer_lines' => [perRootRow($this->tenderProduct)]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('offer_lines');

    $this->patchJson("/api/quotes/{$quote->id}", ['offer_lines' => [perRootRow($this->isoOtherProduct)]])
        ->assertOk();
});

it('AC-010/AC-011: a bound offer keeps its root and the detail exposes it', function () {
    Sanctum::actingAs(perRootActor());
    $id = $this->postJson('/api/quotes', [
        'opportunity_id' => $this->opportunity->id,
        'offer_lines' => [perRootRow($this->isoProduct)],
    ])->assertCreated()->json('data.id');

    $this->getJson("/api/quotes/{$id}")
        ->assertOk()
        ->assertJsonPath('data.offer_root_categories', [['id' => $this->isoRoot->id, 'name' => 'ISO']]);

    $this->patchJson("/api/quotes/{$id}", ['offer_lines' => [perRootRow($this->tenderProduct)]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('offer_lines');
});

it('AC-011: an offer without rows exposes no root lock', function () {
    Sanctum::actingAs(perRootActor());
    $quote = Quote::factory()->create(['opportunity_id' => $this->opportunity->id]);

    $this->getJson("/api/quotes/{$quote->id}")->assertOk()->assertJsonPath('data.offer_root_categories', []);
});

it('AC-012: an opportunity with a bound offer on one of its roots keeps editing its lines', function () {
    Sanctum::actingAs(perRootActor(['opportunities.view', 'opportunities.update', 'opportunities.viewAll']));
    $this->postJson('/api/quotes', [
        'opportunity_id' => $this->opportunity->id,
        'offer_lines' => [perRootRow($this->isoProduct)],
    ])->assertCreated();

    $function = $this->isoChild->business_function_id;
    $line = static fn (ProductCategory $category): array => ['business_function_id' => $function, 'product_category_id' => $category->id];
    $otherIso = ProductCategory::factory()->childOf($this->isoRoot)->create(['business_function_id' => $function]);
    $newRoot = ProductCategory::factory()->create(['business_function_id' => $function]);

    // The unbound Gare root may stay, and the bound ISO root may change category.
    $this->patchJson("/api/opportunities/{$this->opportunity->id}", ['product_lines' => [$line($otherIso), $line($this->tenderChild)]])
        ->assertOk();

    // A root the opportunity does not have: refused.
    $this->patchJson("/api/opportunities/{$this->opportunity->id}", ['product_lines' => [$line($otherIso), $line($newRoot)]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('product_lines');

    // Dropping the bound ISO root: refused.
    $this->patchJson("/api/opportunities/{$this->opportunity->id}", ['product_lines' => [$line($this->tenderChild)]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('product_lines');
});

it('bug 2026-12-02: an unbound offer already on the opportunity is bound to the root the new offers leave it', function () {
    $unbound = Quote::factory()->create(['opportunity_id' => $this->opportunity->id]);
    Sanctum::actingAs(perRootActor());

    $this->postJson('/api/quotes', [
        'opportunity_id' => $this->opportunity->id,
        'offer_lines' => [perRootRow($this->tenderProduct)],
    ])->assertCreated();

    expect($unbound->refresh()->root_product_category_id)->toBe($this->isoRoot->id);
});
