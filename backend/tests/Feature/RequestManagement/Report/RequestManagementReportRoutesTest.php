<?php

use App\Models\ProductCategory;
use App\Models\User;
use App\RequestManagement\RequestModule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

// AC-024: the report routes must resolve to
// RequestManagementReportController, never be swallowed by the
// `request-management/{quote}` wildcard, and must be registered BEFORE it.
// Spec 0465: status and download of a run are the unified /api/exports/runs
// endpoints, the report has no {exportRun} route any more.

uses(RefreshDatabase::class);

it('resolves the report routes to their own controller, declared before the {quote} wildcard', function () {
    $routes = collect(Route::getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/request-management'))
        ->values();

    $reportIndex = $routes->search(fn ($route) => $route->uri() === 'api/request-management/report');
    $categoriesIndex = $routes->search(fn ($route) => $route->uri() === 'api/request-management/report/categories');
    $quoteShowIndex = $routes->search(fn ($route) => $route->uri() === 'api/request-management/{quote}' && in_array('GET', $route->methods(), true));

    expect($reportIndex)->not->toBeFalse()
        ->and($categoriesIndex)->not->toBeFalse()
        ->and($quoteShowIndex)->not->toBeFalse()
        ->and($reportIndex)->toBeLessThan($quoteShowIndex)
        ->and($categoriesIndex)->toBeLessThan($quoteShowIndex);

    expect($routes[$reportIndex]->getActionName())->toContain('RequestManagementReportController')
        ->and($routes[$categoriesIndex]->getActionName())->toContain('RequestManagementReportController@categories');
});

it('has no per-module status or download route for a run any more', function () {
    $uris = collect(Route::getRoutes())->map(fn ($route) => $route->uri());

    expect($uris->contains('api/request-management/report/{exportRun}'))->toBeFalse()
        ->and($uris->contains('api/request-management/report/{exportRun}/download'))->toBeFalse();
});

it('GET report/categories actually resolves to the categories list, never to the {quote} wildcard (AC-036)', function () {
    // The endpoint resolves all six report branches (ReportBranchResolver),
    // so the config-bound category tree must exist for it to answer at all.
    $formazione = ProductCategory::factory()->create(['name' => 'Formazione']);
    ProductCategory::factory()->childOf($formazione)->create(['name' => 'GOL']);
    ProductCategory::factory()->childOf($formazione)->create(['name' => 'Autoimpiego']);
    ProductCategory::factory()->childOf($formazione)->create(['name' => 'Yisu']);
    ProductCategory::factory()->childOf($formazione)->create(['name' => 'Autofinanziato']);
    ProductCategory::factory()->create(['name' => 'Consulenza']);
    ProductCategory::factory()->create(['name' => 'APL']);

    Permission::findOrCreate(RequestModule::STATISTICS_PERMISSION);
    $actor = User::factory()->create();
    $actor->givePermissionTo(RequestModule::STATISTICS_PERMISSION);
    Sanctum::actingAs($actor);

    $response = $this->getJson('/api/request-management/report/categories')->assertOk();

    $response->assertJsonStructure(['data' => ['categories']])
        ->assertJsonMissingPath('data.export_run');
});

it('never applies throttle middleware to the report routes (AC-025)', function () {
    $routes = collect(Route::getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/request-management/report'));

    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        $throttled = collect($route->gatherMiddleware())->contains(fn (string $middleware) => str_starts_with($middleware, 'throttle'));
        expect($throttled)->toBeFalse();
    }
});
