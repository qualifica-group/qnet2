<?php

declare(strict_types=1);

use App\Enums\QuoteLineType;
use App\Models\BusinessFunction;
use App\Models\Contract;
use App\Models\Opportunity;
use App\Models\OpportunityProductLine;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

/*
 * Spec 0448: an unbound offer with old-catalogue rows may move them to the
 * roots of its request's product lines (offer 28421, contract already signed).
 */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $function = BusinessFunction::factory()->create();
    $categoryUnder = static function (string $name) use ($function): ProductCategory {
        $root = ProductCategory::factory()->create(['name' => $name, 'business_function_id' => $function->id]);

        return ProductCategory::factory()->childOf($root)->create(['business_function_id' => $function->id]);
    };

    $legacyChild = $categoryUnder('[OLD] ISO');
    $legacyChild->forceFill(['is_legacy' => true])->save();
    $this->legacyRoot = $legacyChild->parent;
    $this->isoChild = $categoryUnder('ISO');
    $this->isoRoot = $this->isoChild->parent;

    $this->legacyProduct = Product::factory()->create(['category_id' => $legacyChild->id]);
    $this->isoProduct = Product::factory()->create(['category_id' => $this->isoChild->id]);
    $this->tenderProduct = Product::factory()->create(['category_id' => $categoryUnder('Gare')->id]);

    $opportunity = Opportunity::factory()->create();
    OpportunityProductLine::factory()->create([
        'opportunity_id' => $opportunity->id,
        'business_function_id' => $function->id,
        'product_category_id' => $this->isoChild->id,
    ]);

    $this->quote = Quote::factory()->create(['opportunity_id' => $opportunity->id]);
    Contract::factory()->create(['quote_id' => $this->quote->id]);

    $user = User::factory()->create();
    foreach (['viewAny', 'view', 'update', 'viewAll', 'updateContracted'] as $ability) {
        $user->givePermissionTo(Permission::findOrCreate("quotes.{$ability}", 'web'));
    }
    Sanctum::actingAs($user);
});

/**
 * @return array<string, int>
 */
function legacyOfferRow(Product $product, ?int $id = null): array
{
    return ['id' => $id, 'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10];
}

/**
 * The offer is under contract: every line edit carries the confirmation (spec 0404 E).
 *
 * @param  array<int, array<string, int|null>>  $rows
 * @return array<string, mixed>
 */
function legacyOfferPayload(array $rows): array
{
    return ['offer_lines' => $rows, 'confirm_contracted_edit' => true];
}

it('AC-001: a legacy row moves to a product of the request root keeping its id', function () {
    $line = QuoteLine::factory()->create(['quote_id' => $this->quote->id, 'product_id' => $this->legacyProduct->id, 'line_type' => QuoteLineType::Revenue]);

    $this->patchJson("/api/quotes/{$this->quote->id}", legacyOfferPayload([legacyOfferRow($this->isoProduct, $line->id)]))
        ->assertOk();

    expect($line->refresh()->product_id)->toBe($this->isoProduct->id)
        ->and($this->quote->offerLines()->count())->toBe(1);
});

it('AC-002: a product of a root the request does not have is still refused', function () {
    $line = QuoteLine::factory()->create(['quote_id' => $this->quote->id, 'product_id' => $this->legacyProduct->id, 'line_type' => QuoteLineType::Revenue]);

    $this->patchJson("/api/quotes/{$this->quote->id}", legacyOfferPayload([legacyOfferRow($this->tenderProduct, $line->id)]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('offer_lines');
});

it('AC-003: the detail exposes the legacy root and the request root', function () {
    QuoteLine::factory()->create(['quote_id' => $this->quote->id, 'product_id' => $this->legacyProduct->id, 'line_type' => QuoteLineType::Revenue]);

    $this->getJson("/api/quotes/{$this->quote->id}")
        ->assertOk()
        ->assertJsonPath('data.offer_root_categories', [
            ['id' => $this->isoRoot->id, 'name' => 'ISO'],
            ['id' => $this->legacyRoot->id, 'name' => '[OLD] ISO'],
        ]);
});

it('AC-004: an offer of the new catalogue keeps its own roots only', function () {
    QuoteLine::factory()->create(['quote_id' => $this->quote->id, 'product_id' => $this->tenderProduct->id, 'line_type' => QuoteLineType::Revenue]);

    $this->getJson("/api/quotes/{$this->quote->id}")
        ->assertOk()
        ->assertJsonPath('data.offer_root_categories.0.name', 'Gare')
        ->assertJsonCount(1, 'data.offer_root_categories');

    $this->patchJson("/api/quotes/{$this->quote->id}", legacyOfferPayload([legacyOfferRow($this->isoProduct)]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('offer_lines');
});
