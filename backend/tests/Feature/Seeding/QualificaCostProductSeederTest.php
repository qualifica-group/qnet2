<?php

use App\Enums\ProductUsage;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\VatRate;
use Database\Seeders\QualificaCostProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

// The legacy cost items as new qnet products (user directive 2026-10-16):
// active "Costi" branch, cost-only usage, no legacy anchor.
uses(RefreshDatabase::class);

it('files every cost item under the active Costi branch, usable only as a cost', function (): void {
    test()->seed(QualificaCostProductSeeder::class);

    $root = ProductCategory::query()->where('name', 'Costi')->whereNull('parent_id')->sole();
    $leaves = ProductCategory::query()->where('parent_id', $root->id)->orderBy('id')->get();
    $products = Product::query()->whereIn('category_id', $leaves->pluck('id'))->get();

    expect($root->is_active)->toBeTrue()
        ->and($root->is_selectable)->toBeFalse()
        ->and($root->business_function_id)->toBeNull()
        ->and($leaves->pluck('name')->all())->toBe(['Note spese', 'Articoli'])
        ->and($leaves->every(fn (ProductCategory $leaf): bool => $leaf->is_active && $leaf->is_selectable))->toBeTrue()
        ->and($products)->toHaveCount(7)
        ->and($products->every(fn (Product $product): bool => $product->usages->all() === [ProductUsage::Cost]))->toBeTrue()
        ->and($products->every(fn (Product $product): bool => $product->old_id === null && $product->old_source === null))->toBeTrue()
        ->and(Product::query()->where('name', 'like', '[OLD]%')->exists())->toBeFalse();
});

it('carries the legacy amount as both cost and price, and the 22% rate', function (): void {
    test()->seed(QualificaCostProductSeeder::class);

    $tolls = Product::query()->where('name', 'Pedaggi')->sole();
    $plusVat = VatRate::query()->where('rate', 22)->sole();

    expect((float) $tolls->cost)->toBe(0.0)
        ->and((float) $tolls->price)->toBe(0.0)
        ->and($tolls->vat_rate_id)->toBe($plusVat->id);
});

it('no longer creates the training items merged into the legacy FOR_* products', function (): void {
    test()->seed(QualificaCostProductSeeder::class);

    expect(Product::query()->whereIn('name', ['Docenti formazione', "Commissione d'esame", 'Piattaforma formazione'])->exists())->toBeFalse();
});

it('duplicates nothing on a re-run and keeps a manual edit', function (): void {
    test()->seed(QualificaCostProductSeeder::class);
    Product::query()->where('name', 'Spese varie')->sole()->update(['cost' => 5, 'price' => 5]);

    test()->seed(QualificaCostProductSeeder::class);

    expect(ProductCategory::query()->where('name', 'Costi')->count())->toBe(1)
        ->and(Product::query()->count())->toBe(7)
        ->and((float) Product::query()->where('name', 'Spese varie')->sole()->cost)->toBe(5.0)
        ->and(VatRate::query()->count())->toBe(1);
});
