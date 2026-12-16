<?php

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\QuoteLine;
use App\Models\WorkOrderCost;
use Database\Seeders\QualificaCostProductMergeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * The cost products created in qnet-2 are merged into the legacy ones: their
 * offer and commessa rows follow, the new products are deleted and the legacy
 * ones, renamed without the "[OLD] " mark, become active in the new branch.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->newCategory = ProductCategory::factory()->create(['name' => 'Note spese']);
    $this->legacyCategory = ProductCategory::factory()->create(['name' => '[OLD] Note spese', 'is_active' => false]);

    foreach (QualificaCostProductMergeSeeder::MERGES as [[$newId, $newName], [$keptId, $keptName]]) {
        Product::factory()->costOnly()->create(['id' => $newId, 'name' => $newName, 'category_id' => $this->newCategory->id]);
        Product::factory()->costOnly()->create(['id' => $keptId, 'name' => $keptName, 'category_id' => $this->legacyCategory->id, 'is_active' => false]);
    }
});

it('moves every offer and commessa row of a new product to the legacy one and deletes the new product', function (): void {
    $quoteLine = QuoteLine::factory()->cost()->create(['product_id' => 983]);
    $workOrderCost = WorkOrderCost::factory()->create(['product_id' => 3013]);
    $untouched = WorkOrderCost::factory()->create(['product_id' => 2457]);

    $this->seed(QualificaCostProductMergeSeeder::class);

    expect($quoteLine->fresh()->product_id)->toBe(2457)
        ->and($workOrderCost->fresh()->product_id)->toBe(2460)
        ->and($untouched->fresh()->product_id)->toBe(2457)
        ->and(Product::query()->whereIn('id', [983, 3013, 985, 984, 982, 988])->exists())->toBeFalse();
});

it('keeps the legacy name without the mark and makes the legacy product active in the new branch', function (): void {
    $this->seed(QualificaCostProductMergeSeeder::class);

    $kept = Product::query()->whereIn('id', [2457, 2460, 2459, 2458, 2455, 2446])->orderBy('id')->get();

    expect($kept->pluck('name')->all())->toBe(['Alloggi', 'Spese varie', 'FOR_Docenti', 'FOR_Commissione', 'FOR_Piattaforma', 'FOR_Discenti'])
        ->and($kept->every(fn (Product $product): bool => $product->is_active && $product->category_id === $this->newCategory->id))->toBeTrue();
});

it('changes nothing on a second run', function (): void {
    $workOrderCost = WorkOrderCost::factory()->create(['product_id' => 985]);

    $this->seed(QualificaCostProductMergeSeeder::class);
    $this->seed(QualificaCostProductMergeSeeder::class);

    expect($workOrderCost->fresh()->product_id)->toBe(2459)
        ->and(Product::query()->whereKey(2455)->value('name'))->toBe('Spese varie')
        ->and(Product::query()->whereIn('id', array_map(fn (array $merge): int => $merge[1][0], QualificaCostProductMergeSeeder::MERGES))->count())->toBe(6);
});

it('stops without changes when an id names another product', function (): void {
    Product::query()->whereKey(2460)->update(['name' => 'Altro']);
    $workOrderCost = WorkOrderCost::factory()->create(['product_id' => 3013]);

    expect(fn () => $this->seed(QualificaCostProductMergeSeeder::class))->toThrow(RuntimeException::class);

    expect($workOrderCost->fresh()->product_id)->toBe(3013)
        ->and(Product::query()->whereKey(983)->exists())->toBeTrue();
});
