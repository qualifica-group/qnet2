<?php

declare(strict_types=1);

use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

// System settings: the parent category entries of the list menus, shown or hidden and ordered (spec 0440).
// REQUIREMENT CHANGED (user request 2026-11-30): every active parent category is listed, [OLD] ones included,
// hidden until shown.

uses(RefreshDatabase::class);

const PARENT_CATEGORY_MENUS_URL = '/api/system-settings/parent-category-menus';

beforeEach(function () {
    config(['navigation.items' => [
        ['key' => 'work-orders', 'label' => 'navigation.workOrders', 'icon' => null, 'route' => '/work-orders', 'permission' => 'work-orders.viewAny', 'parent_category_menu' => ['module' => 'work-orders']],
        ['key' => 'commercial', 'label' => 'navigation.commercial', 'icon' => null, 'route' => null, 'permission' => null, 'children' => [
            ['key' => 'quotes', 'label' => 'navigation.quotes', 'icon' => null, 'route' => '/quotes', 'permission' => 'quotes.viewAny', 'parent_category_menu' => ['module' => 'quotes', 'usage_area' => 'opportunities']],
        ]],
    ]]);
});

function parentCategoryMenusAdmin(): User
{
    Role::query()->firstOrCreate(['name' => 'super-admin']);
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    return $user;
}

/**
 * @return array<int, array<string, mixed>>
 */
function parentCategoryMenuEntries(string $module): array
{
    $menus = collect(test()->getJson(PARENT_CATEGORY_MENUS_URL)->assertOk()->json('data.menus'));

    return $menus->firstWhere('module', $module)['entries'];
}

it('lists a module once, as its first menu item, when two items share it (Commesse di Progetto, user request 2026-12-09)', function () {
    config(['navigation.items' => [
        ...config('navigation.items'),
        ['key' => 'project-work-orders', 'label' => 'navigation.projectWorkOrders', 'icon' => null, 'route' => '/project-work-orders', 'permission' => null, 'parent_category_menu' => ['module' => 'work-orders']],
    ]]);
    Sanctum::actingAs(parentCategoryMenusAdmin());

    $menus = $this->getJson(PARENT_CATEGORY_MENUS_URL)->assertOk()->json('data.menus');

    expect(array_column($menus, 'module'))->toBe(['work-orders', 'quotes'])
        ->and($menus[0]['label'])->toBe('navigation.workOrders');
});

it('opens on the menus as they are: current parent categories shown, then the [OLD] ones hidden, each by name', function () {
    $soa = ProductCategory::factory()->create(['name' => 'SOA']);
    $iso = ProductCategory::factory()->create(['name' => 'ISO']);
    $legacy = ProductCategory::factory()->create(['name' => '[OLD] ISO', 'is_legacy' => true]);
    ProductCategory::factory()->create(['name' => 'Spenta', 'is_active' => false]);
    ProductCategory::factory()->create(['name' => 'Figlia', 'parent_id' => $iso->id]);
    Sanctum::actingAs(parentCategoryMenusAdmin());

    $menus = $this->getJson(PARENT_CATEGORY_MENUS_URL)->assertOk()->json('data.menus');

    expect(array_column($menus, 'module'))->toBe(['work-orders', 'quotes'])
        ->and($menus[0]['label'])->toBe('navigation.workOrders')
        ->and($menus[0]['entries'])->toBe([
            ['product_category_id' => $iso->id, 'name' => 'ISO', 'is_enabled' => true],
            ['product_category_id' => $soa->id, 'name' => 'SOA', 'is_enabled' => true],
            ['product_category_id' => $legacy->id, 'name' => '[OLD] ISO', 'is_enabled' => false],
        ]);
});

it('shows an [OLD] parent category in the menu once it is switched on, also to a user limited to its current one', function () {
    $iso = ProductCategory::factory()->create(['name' => 'ISO']);
    $legacy = ProductCategory::factory()->create(['name' => '[OLD] ISO', 'is_legacy' => true, 'current_category_id' => $iso->id]);
    Sanctum::actingAs(parentCategoryMenusAdmin());
    $this->putJson(PARENT_CATEGORY_MENUS_URL.'/work-orders', ['entries' => [
        ['product_category_id' => $iso->id, 'is_enabled' => true],
        ['product_category_id' => $legacy->id, 'is_enabled' => true],
    ]])->assertOk();

    $actor = categoryTabGridActor('work-orders', viewAll: false);
    [$function] = competenceVisibilityCategory();
    grantCompetence($actor, $function, ProductCategory::factory()->create(['parent_id' => $iso->id, 'business_function_id' => $function->id]));
    Sanctum::actingAs($actor);
    $children = collect($this->getJson('/api/navigation')->assertOk()->json('data'))->firstWhere('key', 'work-orders')['children'];

    expect(array_column($children, 'route'))->toBe(['/work-orders', "/work-orders?parent_category={$iso->id}", "/work-orders?parent_category={$legacy->id}"]);
});

it('keeps to the parent categories used in the menu area', function () {
    $common = ProductCategory::factory()->create(['name' => 'Comune', 'usage_area' => 'all']);
    ProductCategory::factory()->create(['name' => 'Solo richieste', 'usage_area' => 'requests']);
    Sanctum::actingAs(parentCategoryMenusAdmin());

    expect(array_column(parentCategoryMenuEntries('quotes'), 'product_category_id'))->toBe([$common->id]);
});

it('saves the order and the switches of one menu, then shows a later parent category last, shown', function () {
    $iso = ProductCategory::factory()->create(['name' => 'ISO']);
    $soa = ProductCategory::factory()->create(['name' => 'SOA']);
    Sanctum::actingAs(parentCategoryMenusAdmin());

    $this->putJson(PARENT_CATEGORY_MENUS_URL.'/work-orders', ['entries' => [
        ['product_category_id' => $soa->id, 'is_enabled' => true],
        ['product_category_id' => $iso->id, 'is_enabled' => false],
    ]])->assertOk()
        ->assertJsonPath('data.menu.module', 'work-orders')
        ->assertJsonPath('data.menu.entries.0.product_category_id', $soa->id)
        ->assertJsonPath('data.menu.entries.1.is_enabled', false);

    $gdpr = ProductCategory::factory()->create(['name' => 'GDPR']);

    expect(parentCategoryMenuEntries('work-orders'))->toBe([
        ['product_category_id' => $soa->id, 'name' => 'SOA', 'is_enabled' => true],
        ['product_category_id' => $iso->id, 'name' => 'ISO', 'is_enabled' => false],
        ['product_category_id' => $gdpr->id, 'name' => 'GDPR', 'is_enabled' => true],
    ])->and(array_column(parentCategoryMenuEntries('quotes'), 'name'))->toBe(['GDPR', 'ISO', 'SOA']);
});

it('shows the menu entries in the saved order, hidden ones left out', function () {
    $iso = ProductCategory::factory()->create(['name' => 'ISO']);
    $soa = ProductCategory::factory()->create(['name' => 'SOA']);
    $gare = ProductCategory::factory()->create(['name' => 'Gare']);
    Sanctum::actingAs(parentCategoryMenusAdmin());
    $this->putJson(PARENT_CATEGORY_MENUS_URL.'/work-orders', ['entries' => [
        ['product_category_id' => $soa->id, 'is_enabled' => true],
        ['product_category_id' => $iso->id, 'is_enabled' => true],
        ['product_category_id' => $gare->id, 'is_enabled' => false],
    ]])->assertOk();

    $viewer = categoryTabGridActor('work-orders');
    Sanctum::actingAs($viewer);
    $children = collect($this->getJson('/api/navigation')->assertOk()->json('data'))->firstWhere('key', 'work-orders')['children'];

    expect(array_column($children, 'route'))->toBe(['/work-orders', "/work-orders?parent_category={$soa->id}", "/work-orders?parent_category={$iso->id}"]);
});

it('refuses a parent category that is not a candidate of the menu', function () {
    $inactive = ProductCategory::factory()->create(['name' => 'Spenta', 'is_active' => false]);
    $requestsOnly = ProductCategory::factory()->create(['name' => 'Solo richieste', 'usage_area' => 'requests']);
    Sanctum::actingAs(parentCategoryMenusAdmin());

    $this->putJson(PARENT_CATEGORY_MENUS_URL.'/work-orders', ['entries' => [['product_category_id' => $inactive->id, 'is_enabled' => true]]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('entries.0.product_category_id');
    $this->putJson(PARENT_CATEGORY_MENUS_URL.'/quotes', ['entries' => [['product_category_id' => $requestsOnly->id, 'is_enabled' => true]]])
        ->assertUnprocessable();
    $this->putJson(PARENT_CATEGORY_MENUS_URL.'/work-orders', [])->assertUnprocessable()->assertJsonValidationErrors('entries');
});

it('answers 404 for a module without a menu, or not a module at all', function () {
    Sanctum::actingAs(parentCategoryMenusAdmin());

    $this->putJson(PARENT_CATEGORY_MENUS_URL.'/contracts', ['entries' => []])->assertNotFound();
    $this->putJson(PARENT_CATEGORY_MENUS_URL.'/nothing', ['entries' => []])->assertNotFound();
});

it('is for the super-admin only', function () {
    Sanctum::actingAs(categoryTabGridActor('work-orders'));

    $this->getJson(PARENT_CATEGORY_MENUS_URL)->assertForbidden();
    $this->putJson(PARENT_CATEGORY_MENUS_URL.'/work-orders', ['entries' => []])->assertForbidden();
});
