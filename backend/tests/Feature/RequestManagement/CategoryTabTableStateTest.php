<?php

declare(strict_types=1);

use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

// Spec 0452: on a grid with category tabs the saved column layout and the
// saved filters belong to the tab they were changed in. "Tutte" keeps its own
// (the grid-level row), and grids without tabs are unchanged.

uses(RefreshDatabase::class);

const TAB_STATE_GRID = 'request-management';

const TAB_STATE_FILTER = ['company_name' => ['filterType' => 'text', 'type' => 'contains', 'filter' => 'acme']];

/**
 * The config of one tab: `$tab` is the query string naming it, '' for "Tutte".
 *
 * @return array<string, mixed>
 */
function tabStateConfig(object $test, string $tab): array
{
    $query = $tab === '' ? '' : "?{$tab}";

    return $test->getJson('/api/tables/'.TAB_STATE_GRID."/columns{$query}")->assertOk()->json('data');
}

/**
 * @param  array<string, mixed>  $config
 * @return array<string, mixed>|null
 */
function tabStateColumn(array $config, string $columnId): ?array
{
    return collect($config['columns'])->firstWhere('id', $columnId);
}

it('keeps a layout change in the category tab it was made in', function () {
    [$categoryA, $categoryB] = ProductCategory::factory()->count(2)->create();
    Sanctum::actingAs(categoryTabGridActor(TAB_STATE_GRID));

    $this->postJson('/api/tables/'.TAB_STATE_GRID.'/preferences', [
        'columns' => [['id' => 'company_name', 'visible' => false, 'width' => 320, 'order' => 0]],
        'product_category_id' => $categoryA->id,
    ])->assertOk();

    expect(tabStateColumn(tabStateConfig($this, "product_category_id={$categoryA->id}"), 'company_name'))
        ->visible->toBeFalse()
        ->width->toBe(320)
        ->and(tabStateColumn(tabStateConfig($this, "product_category_id={$categoryB->id}"), 'company_name')['visible'])->toBeTrue()
        ->and(tabStateColumn(tabStateConfig($this, ''), 'company_name')['visible'])->toBeTrue()
        ->and(tabStateConfig($this, "product_category_id={$categoryB->id}")['customized'])->toBeFalse();
});

it('keeps a layout change made in Tutte out of the category tabs', function () {
    $category = ProductCategory::factory()->create();
    Sanctum::actingAs(categoryTabGridActor(TAB_STATE_GRID));

    $this->postJson('/api/tables/'.TAB_STATE_GRID.'/preferences', [
        'columns' => [['id' => 'company_name', 'visible' => false, 'order' => 0]],
    ])->assertOk();

    expect(tabStateColumn(tabStateConfig($this, ''), 'company_name')['visible'])->toBeFalse()
        ->and(tabStateColumn(tabStateConfig($this, "product_category_id={$category->id}"), 'company_name')['visible'])->toBeTrue()
        ->and(tabStateColumn(tabStateConfig($this, "product_category_branch_id={$category->id}"), 'company_name')['visible'])->toBeTrue();
});

it('keeps saved filters in the tab they were applied in, a root tab apart from the same category', function () {
    $category = ProductCategory::factory()->create();
    Sanctum::actingAs(categoryTabGridActor(TAB_STATE_GRID));

    $this->postJson('/api/tables/'.TAB_STATE_GRID.'/filters', [
        'filterModel' => TAB_STATE_FILTER,
        'product_category_branch_id' => $category->id,
    ])->assertOk();

    expect(tabStateConfig($this, "product_category_branch_id={$category->id}"))
        ->filterState->toBe(TAB_STATE_FILTER)
        ->filtersCustomized->toBeTrue()
        ->and(tabStateConfig($this, "product_category_id={$category->id}")['filtersCustomized'])->toBeFalse()
        ->and(tabStateConfig($this, '')['filtersCustomized'])->toBeFalse();
});

it('resets only the tab the reset names', function () {
    [$categoryA, $categoryB] = ProductCategory::factory()->count(2)->create();
    Sanctum::actingAs(categoryTabGridActor(TAB_STATE_GRID));

    foreach ([$categoryA, $categoryB] as $category) {
        $this->postJson('/api/tables/'.TAB_STATE_GRID.'/preferences', [
            'columns' => [['id' => 'company_name', 'visible' => false, 'order' => 0]],
            'product_category_id' => $category->id,
        ])->assertOk();
        $this->postJson('/api/tables/'.TAB_STATE_GRID.'/filters', [
            'filterModel' => TAB_STATE_FILTER,
            'product_category_id' => $category->id,
        ])->assertOk();
    }

    $this->deleteJson('/api/tables/'.TAB_STATE_GRID."/preferences?product_category_id={$categoryA->id}")->assertNoContent();
    $this->deleteJson('/api/tables/'.TAB_STATE_GRID."/filters?product_category_id={$categoryA->id}")->assertNoContent();

    expect(tabStateConfig($this, "product_category_id={$categoryA->id}"))
        ->customized->toBeFalse()
        ->filtersCustomized->toBeFalse()
        ->and(tabStateConfig($this, "product_category_id={$categoryB->id}"))
        ->customized->toBeTrue()
        ->filtersCustomized->toBeTrue();
});

it('keeps one grid-level layout on a grid without category tabs', function () {
    $category = ProductCategory::factory()->create();
    Sanctum::actingAs(categoryTabGridActor('quotes'));

    $this->postJson('/api/tables/quotes/preferences', [
        'columns' => [['id' => 'code', 'visible' => false, 'order' => 0]],
        'product_category_branch_id' => $category->id,
    ])->assertOk();

    $column = collect($this->getJson('/api/tables/quotes/columns')->assertOk()->json('data.columns'))->firstWhere('id', 'code');

    expect($column['visible'])->toBeFalse();
});

it('rejects a reset naming a category that does not exist', function (string $endpoint) {
    Sanctum::actingAs(categoryTabGridActor(TAB_STATE_GRID));

    $this->deleteJson('/api/tables/'.TAB_STATE_GRID."/{$endpoint}?product_category_id=999999")->assertUnprocessable();
})->with(['preferences', 'filters']);

it('forbids a reset to an actor who cannot see the grid', function (string $endpoint) {
    $category = ProductCategory::factory()->create();
    Sanctum::actingAs(categoryTabGridActor(TAB_STATE_GRID, viewAll: false, viewAny: false));

    $this->deleteJson('/api/tables/'.TAB_STATE_GRID."/{$endpoint}?product_category_id={$category->id}")->assertForbidden();
})->with(['preferences', 'filters']);
