<?php

declare(strict_types=1);

use App\Enums\AttributeContext;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

// User request 2026-11-30: on the Commesse grid a parent category shows the flexible fields of its whole branch
// (many live only on a sub-category, e.g. "Totale Ricevuto Regione"); the "Sottocategoria" filter, shown once a
// parent category is picked, lists the categories under it and narrows the columns to the picked ones.

uses(RefreshDatabase::class);

/**
 * A root with two children, each carrying its own WorkOrder field (`first_field`, `second_field`).
 *
 * @return array{0: ProductCategory, 1: ProductCategory, 2: ProductCategory}
 */
function subCategoryBranch(): array
{
    $root = ProductCategory::factory()->create();
    [$first] = categoryTabAttribute(AttributeContext::WorkOrder, 'decimal', ['code' => 'first_field'], ProductCategory::factory()->create(['parent_id' => $root->id]));
    [$second] = categoryTabAttribute(AttributeContext::WorkOrder, 'text', ['code' => 'second_field'], ProductCategory::factory()->create(['parent_id' => $root->id]));

    return [$root, $first, $second];
}

/**
 * @param  array<string, mixed>  $advancedFilters
 * @return array<int, string>
 */
function subCategoryColumnIds(array $advancedFilters): array
{
    categoryTabSaveFilters('work-orders', $advancedFilters)->assertOk();

    return filterDrivenAttrIds(categoryTabConfigColumns('work-orders'));
}

it('shows the fields of every sub-category for a parent category alone', function () {
    [$root] = subCategoryBranch();
    categoryTabAttribute(AttributeContext::WorkOrder, 'text', ['code' => 'root_field'], $root);
    Sanctum::actingAs(workOrderUserWith(['viewAny']));

    expect(subCategoryColumnIds(['parent_category' => [$root->id]]))->toEqualCanonicalizing(['attr.root_field', 'attr.first_field', 'attr.second_field']);
});

it('narrows the columns to the picked sub-categories', function () {
    [$root, $first, $second] = subCategoryBranch();
    Sanctum::actingAs(workOrderUserWith(['viewAny']));

    expect(subCategoryColumnIds(['parent_category' => [$root->id], 'product_category' => [$first->id]]))->toBe(['attr.first_field'])
        ->and(subCategoryColumnIds(['parent_category' => [$root->id], 'product_category' => [$first->id, $second->id]]))
        ->toEqualCanonicalizing(['attr.first_field', 'attr.second_field']);
});

it('reads and filters a sub-category field on the rows of the parent category', function () {
    [$root, $first] = subCategoryBranch();
    $matching = categoryTabWorkOrder([$first]);
    $matching->forceFill(['attribute_values' => ['first_field' => 120.5]])->save();
    categoryTabWorkOrder([$first])->forceFill(['attribute_values' => ['first_field' => 10]])->save();
    Sanctum::actingAs(workOrderUserWith(['viewAny']));

    $rows = $this->postJson('/api/tables/work-orders/rows', [
        'startRow' => 0,
        'endRow' => 25,
        'advancedFilters' => ['parent_category' => [$root->id]],
        'filterModel' => ['attr.first_field' => ['filterType' => 'number', 'type' => 'greaterThan', 'filter' => 100]],
    ])->assertOk()->json('items');

    expect(array_column($rows, 'id'))->toBe([$matching->id]);
});

it('lists on the parent category page the sub-categories of that page, with no dependency on the hidden filter', function () {
    [$root] = subCategoryBranch();
    Sanctum::actingAs(workOrderUserWith(['viewAny']));

    $config = $this->getJson("/api/tables/work-orders/columns?product_category_branch_id={$root->id}")->assertOk()->json('data');
    $subCategory = collect($config['advancedFilters'])->firstWhere('name', 'product_category');

    expect($subCategory)->not->toHaveKey('dependency')
        ->and($subCategory['source']['params'])->toMatchArray(['parent_category_roots' => (string) $root->id])
        ->and(filterDrivenAttrIds($config['columns']))->toEqualCanonicalizing(['attr.first_field', 'attr.second_field']);
});

it('lists only the categories under the picked roots and their linked legacy roots', function () {
    [$root, $first, $second] = subCategoryBranch();
    $legacyRoot = ProductCategory::factory()->create(['is_legacy' => true, 'current_category_id' => $root->id]);
    $legacyChild = ProductCategory::factory()->create(['parent_id' => $legacyRoot->id]);
    ProductCategory::factory()->create(['parent_id' => ProductCategory::factory()->create()->id]);
    Sanctum::actingAs(workOrderUserWith(['viewAny']));

    $ids = $this->getJson("/api/product-categories/for-select?include_inactive=1&actor_roots=work-orders&parent_category_roots={$root->id}")
        ->assertOk()->json('items');

    expect(array_column($ids, 'id'))->toEqualCanonicalizing([$first->id, $second->id, $legacyChild->id]);
});

it('refuses parent roots without the module, or not a list of ids', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));

    $this->getJson('/api/product-categories/for-select?parent_category_roots=1')->assertUnprocessable();
    $this->getJson('/api/product-categories/for-select?actor_roots=work-orders&parent_category_roots=1;2')->assertUnprocessable();
});
