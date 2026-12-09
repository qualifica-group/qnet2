<?php

declare(strict_types=1);

use App\Models\ProductCategory;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

// One menu sub-entry per parent category under Commesse, Opportunita' and Offerte (spec 0439, user choice
// 2026-11-30: the current parent categories, no [OLD] ones).

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['navigation.items' => [
        ['key' => 'work-orders', 'label' => 'navigation.workOrders', 'icon' => null, 'route' => '/work-orders', 'permission' => 'work-orders.viewAny', 'parent_category_menu' => ['module' => 'work-orders']],
        ['key' => 'opportunities', 'label' => 'navigation.opportunities', 'icon' => null, 'route' => '/opportunities', 'permission' => 'opportunities.viewAny', 'parent_category_menu' => ['module' => 'opportunities', 'usage_area' => 'opportunities']],
        ['key' => 'dashboard', 'label' => 'navigation.dashboard', 'icon' => null, 'route' => '/dashboard', 'permission' => null],
    ]]);
});

/**
 * @return array<int, array<string, mixed>>
 */
function parentCategoryMenuChildren(string $key, string $query = ''): array
{
    $items = collect(test()->getJson("/api/navigation{$query}")->assertOk()->json('data'));

    return $items->firstWhere('key', $key)['children'] ?? [];
}

it('lists "Tutte" then the current active parent categories by name, each opening the list narrowed to it', function () {
    $soa = ProductCategory::factory()->create(['name' => 'SOA']);
    $iso = ProductCategory::factory()->create(['name' => 'ISO']);
    ProductCategory::factory()->create(['name' => '[OLD] ISO', 'is_legacy' => true]);
    ProductCategory::factory()->create(['name' => 'Spenta', 'is_active' => false]);
    ProductCategory::factory()->create(['name' => 'Figlia', 'parent_id' => $iso->id]);
    Sanctum::actingAs(categoryTabGridActor('work-orders'));

    $children = parentCategoryMenuChildren('work-orders');

    expect($children)->toHaveCount(3)
        ->and($children[0])->toMatchArray([
            'key' => 'work-orders.parent-category.all',
            'label' => 'navigation.allParentCategories',
            'route' => '/work-orders',
            'children' => [],
        ])
        ->and($children[0])->not->toHaveKey('text')
        ->and($children[1])->toMatchArray([
            'key' => "work-orders.parent-category.{$iso->id}",
            'label' => 'ISO',
            'text' => 'ISO',
            'route' => "/work-orders?parent_category={$iso->id}",
            'type' => 'item',
            'children' => [],
        ])
        ->and($children[2]['route'])->toBe("/work-orders?parent_category={$soa->id}");
});

it('gives Commesse di Progetto the Commesse parent category entries, opening its own list (user request 2026-12-09)', function () {
    config(['navigation.items' => [
        ...config('navigation.items'),
        ['key' => 'project-work-orders', 'label' => 'navigation.projectWorkOrders', 'icon' => null, 'route' => '/project-work-orders', 'permission' => null, 'parent_category_menu' => ['module' => 'work-orders']],
    ]]);
    $iso = ProductCategory::factory()->create(['name' => 'ISO']);
    Sanctum::actingAs(categoryTabGridActor('work-orders'));

    expect(array_column(parentCategoryMenuChildren('project-work-orders'), 'route'))->toBe(['/project-work-orders', "/project-work-orders?parent_category={$iso->id}"])
        ->and(array_column(parentCategoryMenuChildren('work-orders'), 'route'))->toBe(['/work-orders', "/work-orders?parent_category={$iso->id}"]);
});

it('lists only the parent categories of a limited user', function () {
    $actor = categoryTabGridActor('work-orders', viewAll: false);
    [$function, $root] = competenceVisibilityCategory();
    grantCompetence($actor, $function, ProductCategory::factory()->create(['parent_id' => $root->id, 'business_function_id' => $function->id]));
    ProductCategory::factory()->create(['name' => 'Altra']);
    Sanctum::actingAs($actor);

    expect(array_column(parentCategoryMenuChildren('work-orders'), 'route'))->toBe(['/work-orders', "/work-orders?parent_category={$root->id}"]);
});

it('adds no sub-entry, not even "Tutte", when the user has no parent category to list', function () {
    Sanctum::actingAs(categoryTabGridActor('work-orders'));

    expect(parentCategoryMenuChildren('work-orders'))->toBe([]);
});

it('keeps to the parent categories used in the module area', function () {
    $both = ProductCategory::factory()->create(['name' => 'Comune', 'usage_area' => 'all']);
    ProductCategory::factory()->create(['name' => 'Solo richieste', 'usage_area' => 'requests']);
    Sanctum::actingAs(categoryTabGridActor('opportunities'));

    expect(array_column(parentCategoryMenuChildren('opportunities'), 'route'))->toBe(['/opportunities', "/opportunities?parent_category={$both->id}"]);
});

it('generates nothing for an item that does not ask for it, nor for a user who cannot see the item', function () {
    ProductCategory::factory()->create(['name' => 'ISO']);
    Sanctum::actingAs(User::factory()->create());

    $items = collect($this->getJson('/api/navigation')->assertOk()->json('data'));

    expect($items->pluck('key')->all())->toBe(['dashboard'])
        ->and($items->first()['children'])->toBe([])
        ->and($items->first())->not->toHaveKey('text');
});

it('keeps the generated entries in an App holding the item', function () {
    $iso = ProductCategory::factory()->create(['name' => 'ISO']);
    Workspace::factory()->withKeys(['work-orders'])->create(['slug' => 'operations']);
    Sanctum::actingAs(categoryTabGridActor('work-orders'));

    expect(array_column(parentCategoryMenuChildren('work-orders', '?workspace=operations'), 'route'))->toBe(['/work-orders', "/work-orders?parent_category={$iso->id}"]);
});
