<?php

declare(strict_types=1);

use App\Enums\AttributeContext;
use App\Models\ExportRun;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

// The list pages reached from a parent category menu entry (spec 0439): Commesse, Opportunita' and Offerte
// narrowed to that category's branch through `productCategoryBranchId`, with its `attr.*` columns.

uses(RefreshDatabase::class);

/** A record of $domain on $category. */
function parentCategoryPageRecord(string $domain, ProductCategory $category): int
{
    return match ($domain) {
        'work-orders' => categoryTabWorkOrder([$category])->id,
        'opportunities' => categoryTabOpportunity($category)->id,
        'quotes' => categoryTabQuote([$category])->id,
    };
}

/**
 * @param  array<string, mixed>  $extra
 * @return array<int, int>
 */
function parentCategoryPageIds(string $domain, array $extra = []): array
{
    $items = test()->postJson("/api/tables/{$domain}/rows", ['startRow' => 0, 'endRow' => 50, ...$extra])->assertOk()->json('items');

    return collect($items)->pluck('id')->sort()->values()->all();
}

dataset('parent category pages', ['work-orders', 'opportunities', 'quotes']);

it('narrows the rows to the branch of the page parent category', function (string $domain) {
    $root = ProductCategory::factory()->create();
    $child = ProductCategory::factory()->create(['parent_id' => $root->id]);
    $other = ProductCategory::factory()->create();
    $inRoot = parentCategoryPageRecord($domain, $root);
    $inChild = parentCategoryPageRecord($domain, $child);
    $outside = parentCategoryPageRecord($domain, $other);
    Sanctum::actingAs(categoryTabGridActor($domain));

    expect(parentCategoryPageIds($domain, ['productCategoryBranchId' => $root->id]))->toBe(collect([$inRoot, $inChild])->sort()->values()->all())
        ->and(parentCategoryPageIds($domain))->toBe(collect([$inRoot, $inChild, $outside])->sort()->values()->all());
})->with('parent category pages');

it('shows the attr columns of the page parent category, whatever the saved filters say', function (string $grid, AttributeContext $context, Closure $makeRecord) {
    [$root] = categoryTabAttribute($context, 'text', ['code' => 'page_field']);
    $makeRecord($root);
    Sanctum::actingAs(categoryTabGridActor($grid));

    $columns = $this->getJson("/api/tables/{$grid}/columns?product_category_branch_id={$root->id}")->assertOk()->json('data.columns');
    $row = $this->postJson("/api/tables/{$grid}/rows", ['startRow' => 0, 'endRow' => 5, 'productCategoryBranchId' => $root->id])->assertOk()->json('items.0');

    expect(array_column($columns, 'id'))->toContain('attr.page_field')
        ->and(array_keys($row))->toContain('attr.page_field');
})->with([
    'work-orders' => ['work-orders', AttributeContext::WorkOrder, fn ($root) => categoryTabWorkOrder([$root])],
    'quotes' => ['quotes', AttributeContext::Quote, fn ($root) => categoryTabQuote([$root])],
]);

it('exports only the page parent category with its attr columns', function () {
    Storage::fake('local');
    [$root] = categoryTabAttribute(AttributeContext::WorkOrder, 'text', ['code' => 'page_field']);
    categoryTabWorkOrder([$root])->forceFill(['attribute_values' => ['page_field' => 'inside']])->save();
    categoryTabWorkOrder([ProductCategory::factory()->create()]);
    $actor = categoryTabGridActor('work-orders');
    $actor->givePermissionTo(Permission::findOrCreate('work-orders.export', 'web'));
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/exports/work-orders', [
        'format' => 'csv',
        'columns' => [['colId' => 'attr.page_field', 'header' => 'Field']],
        'productCategoryBranchId' => $root->id,
    ])->assertCreated();
    $run = ExportRun::findOrFail($response->json('data.export_run.id'));

    expect(array_column(array_slice(categoryTabCsvRows(Storage::disk('local')->get($run->fresh()->file_path)), 1), 0))->toBe(['inside']);
});
