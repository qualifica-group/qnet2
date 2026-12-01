<?php

declare(strict_types=1);

use App\Models\ParentCategoryMenuEntry;
use App\Models\ProductCategory;
use App\Services\Navigation\ParentCategoryMenuSettings;
use App\Tables\Shared\ParentCategoryListModule;
use Illuminate\Foundation\Testing\RefreshDatabase;

// The default of the parent category menu entries: the legacy QNet menu order (spec 0440, user request 2026-11-30).

uses(RefreshDatabase::class);

function parentCategoryMenuLegacyOrderMigration(): object
{
    return require database_path('migrations/2026_12_30_100100_seed_parent_category_menu_legacy_order.php');
}

it('puts the legacy menu entries first, in the legacy order, then the other parent categories', function () {
    foreach (['Gare', 'ISO', 'Accreditamenti', 'SOA', 'GDPR'] as $name) {
        ProductCategory::factory()->create(['name' => $name]);
    }
    ProductCategory::factory()->create(['name' => '[OLD] R&S', 'is_legacy' => true]);
    ProductCategory::factory()->create(['name' => '[OLD] HACCP', 'is_legacy' => true]);

    parentCategoryMenuLegacyOrderMigration()->up();

    $entries = app(ParentCategoryMenuSettings::class)->entries(ParentCategoryListModule::WorkOrders, null);

    expect($entries->map(fn (array $entry): string => $entry['name'].($entry['is_enabled'] ? '' : ' (nascosta)'))->all())
        ->toBe(['ISO', 'SOA', 'GDPR', '[OLD] R&S', 'Gare', 'Accreditamenti', '[OLD] HACCP (nascosta)'])
        ->and(app(ParentCategoryMenuSettings::class)->entries(ParentCategoryListModule::Quotes, null)->pluck('name')->take(5)->all())
        ->toBe(['ISO', '[OLD] R&S', 'GDPR', 'Gare', 'SOA']);
});

it('leaves a menu that already has entries alone, and the rollback removes the default', function () {
    $iso = ProductCategory::factory()->create(['name' => 'ISO']);
    ProductCategory::factory()->create(['name' => 'SOA']);
    ParentCategoryMenuEntry::query()->create(['module' => 'work-orders', 'product_category_id' => $iso->id, 'sort_order' => 0, 'is_enabled' => false]);

    $migration = parentCategoryMenuLegacyOrderMigration();
    $migration->up();

    expect(ParentCategoryMenuEntry::query()->where('module', 'work-orders')->count())->toBe(1)
        ->and(ParentCategoryMenuEntry::query()->where('module', 'quotes')->count())->toBe(2);

    $migration->down();

    expect(ParentCategoryMenuEntry::query()->count())->toBe(0);
});
