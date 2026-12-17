<?php

declare(strict_types=1);

use App\Migrations\Sources\ProductsSource;
use App\Models\Product;
use Database\Seeders\ProductLegacyServiceCodeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Spatie\Activitylog\Models\Activity;

/**
 * Spec 0464, D-10: the products imported before the service code take the
 * legacy `spec_service`, quietly.
 */
uses(RefreshDatabase::class);

/**
 * A product imported from the legacy `services`, with an old last change.
 */
function legacyServiceCodeProduct(int $oldId, ?int $code = null, string $oldSource = ProductsSource::OLD_SOURCE): Product
{
    $product = Product::factory()->create(['name' => "Service {$oldId}"]);
    $product->forceFill([
        'old_id' => $oldId,
        'old_source' => $oldSource,
        'legacy_service_code' => $code,
        'updated_at' => '2026-11-18 10:00:00',
    ])->saveQuietly();

    return $product;
}

it('writes the legacy service code of every imported product, quietly', function () {
    $iso = legacyServiceCodeProduct(10);
    $changed = legacyServiceCodeProduct(11, 4);
    $cleared = legacyServiceCodeProduct(12, 2);
    $notSent = legacyServiceCodeProduct(13, 6);
    $costProduct = legacyServiceCodeProduct(10, null, 'expense_reports');
    $native = Product::factory()->create();
    Activity::query()->delete();

    fakeLegacyRealign('products', [], [], [
        ['id' => 10, 'name' => 'Renamed in legacy', 'spec_service' => 2],
        ['id' => 11, 'spec_service' => 12],
        ['id' => 12, 'spec_service' => null],
    ]);

    test()->seed(ProductLegacyServiceCodeSeeder::class);

    expect($iso->fresh()->legacy_service_code)->toBe(2)
        ->and($iso->fresh()->name)->toBe('Service 10')
        ->and($iso->fresh()->updated_at->toDateTimeString())->toBe('2026-11-18 10:00:00')
        ->and($changed->fresh()->legacy_service_code)->toBe(12)
        ->and($cleared->fresh()->legacy_service_code)->toBeNull()
        ->and($notSent->fresh()->legacy_service_code)->toBe(6)
        ->and($costProduct->fresh()->legacy_service_code)->toBeNull()
        ->and($native->fresh()->legacy_service_code)->toBeNull()
        ->and(Activity::query()->count())->toBe(0);
});

it('asks the legacy only for the imported services, by id', function () {
    legacyServiceCodeProduct(21);
    legacyServiceCodeProduct(22);
    legacyServiceCodeProduct(23, null, 'expense_reports');

    fakeLegacyRealign('products', [], [], []);

    test()->seed(ProductLegacyServiceCodeSeeder::class);

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/products')
        && ($request->data()['only_ids'] ?? null) === '21,22');
});

it('changes nothing on a second run', function () {
    $product = legacyServiceCodeProduct(30);
    fakeLegacyRealign('products', [], [], [['id' => 30, 'spec_service' => 16]]);

    test()->seed(ProductLegacyServiceCodeSeeder::class);
    test()->seed(ProductLegacyServiceCodeSeeder::class);

    expect($product->fresh()->legacy_service_code)->toBe(16);
});
