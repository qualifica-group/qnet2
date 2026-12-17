<?php

use App\Models\ProductCategory;
use App\Models\User;
use App\Services\RequestManagement\Report\ReportBranchResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

// GET /api/request-management/report/dashboard (spec 0107 data_contract,
// AC-001/002/003/013/014).

uses(RefreshDatabase::class);

if (! function_exists('dashboardActorWith')) {
    /**
     * @param  array<int, string>  $abilities
     */
    function dashboardActorWith(array $abilities): User
    {
        foreach (['statistics', 'viewAll'] as $ability) {
            Permission::findOrCreate(requestReportPermission($ability));
        }

        $user = User::factory()->create();

        foreach ($abilities as $ability) {
            $user->givePermissionTo(requestReportPermission($ability));
        }

        return $user;
    }
}

if (! function_exists('dashboardCategoryTree')) {
    /**
     * @return array<string, ProductCategory>
     */
    function dashboardCategoryTree(): array
    {
        $formazione = ProductCategory::factory()->create(['name' => 'Formazione']);

        return [
            'gol' => ProductCategory::factory()->childOf($formazione)->reportable()->create(['name' => 'GOL']),
            'autoimpiego' => ProductCategory::factory()->childOf($formazione)->reportable()->create(['name' => 'Autoimpiego']),
            'yisu' => ProductCategory::factory()->childOf($formazione)->reportable()->create(['name' => 'Yisu']),
            'autofinanziato' => ProductCategory::factory()->childOf($formazione)->reportable()->create(['name' => 'Autofinanziato']),
            'consulenza' => ProductCategory::factory()->reportable()->create(['name' => 'Consulenza']),
            'apl' => ProductCategory::factory()->reportable()->create(['name' => 'APL']),
        ];
    }
}

if (! function_exists('dashboardQuery')) {
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    function dashboardQuery(array $overrides = []): array
    {
        return array_merge([
            'date_from' => '2026-09-01',
            'date_to' => '2026-09-30',
            'category_keys' => app(ReportBranchResolver::class)->keys(),
            'row_mode' => 'all',
        ], $overrides);
    }
}

// ---------------------------------------------------------------------------
// AC-001
// ---------------------------------------------------------------------------

it('200s with applied/summary/categories for an authorized actor (AC-001)', function () {
    dashboardCategoryTree();
    $actor = dashboardActorWith(['statistics', 'viewAll']);
    Sanctum::actingAs($actor);

    $response = $this->getJson('/api/request-management/report/dashboard?'.http_build_query(dashboardQuery()))
        ->assertOk();

    $response->assertJsonPath('success', true)
        ->assertJsonStructure([
            'data' => [
                'applied',
                'summary' => [['key', 'label', 'value']],
                'categories' => [['key', 'label', 'summary' => [['key', 'label', 'value']], 'charts']],
            ],
        ]);
});

it('403s without request-statistics.view (AC-001)', function () {
    dashboardCategoryTree();
    $actor = dashboardActorWith([]);
    Sanctum::actingAs($actor);

    $this->getJson('/api/request-management/report/dashboard?'.http_build_query(dashboardQuery()))
        ->assertForbidden();
});

// ---------------------------------------------------------------------------
// AC-002
// ---------------------------------------------------------------------------

// Spec 0169 D-2: an open bound is accepted and echoed back as null.
it('accepts an open date bound and echoes it as null', function (array $drop, ?string $from, ?string $to) {
    dashboardCategoryTree();
    $actor = dashboardActorWith(['statistics']);
    Sanctum::actingAs($actor);

    $query = array_diff_key(dashboardQuery(), array_flip($drop));

    $this->getJson('/api/request-management/report/dashboard?'.http_build_query($query))
        ->assertOk()
        ->assertJsonPath('data.applied.date_from', $from)
        ->assertJsonPath('data.applied.date_to', $to);
})->with([
    'only date_to' => [['date_from'], null, '2026-09-30'],
    'only date_from' => [['date_to'], '2026-09-01', null],
    'neither' => [['date_from', 'date_to'], null, null],
]);

it('422s when date_to is before date_from (AC-002)', function () {
    dashboardCategoryTree();
    $actor = dashboardActorWith(['statistics']);
    Sanctum::actingAs($actor);

    $query = dashboardQuery(['date_from' => '2026-09-30', 'date_to' => '2026-09-01']);

    $this->getJson('/api/request-management/report/dashboard?'.http_build_query($query))
        ->assertStatus(422)
        ->assertJsonValidationErrors('date_to');
});

it('422s when category_keys is empty (AC-002)', function () {
    dashboardCategoryTree();
    $actor = dashboardActorWith(['statistics']);
    Sanctum::actingAs($actor);

    $query = dashboardQuery(['category_keys' => []]);

    $this->getJson('/api/request-management/report/dashboard?'.http_build_query($query))
        ->assertStatus(422)
        ->assertJsonValidationErrors('category_keys');
});

it('422s when category_keys has an unknown key, never reaching a query (AC-002)', function () {
    $categories = dashboardCategoryTree();
    $actor = dashboardActorWith(['statistics']);
    Sanctum::actingAs($actor);

    $query = dashboardQuery(['category_keys' => [(string) $categories['gol']->id, 'not-a-real-branch']]);

    $this->getJson('/api/request-management/report/dashboard?'.http_build_query($query))
        ->assertStatus(422)
        ->assertJsonValidationErrors('category_keys.1');
});

it('422s when row_mode is not one of the three values (AC-002)', function () {
    dashboardCategoryTree();
    $actor = dashboardActorWith(['statistics']);
    Sanctum::actingAs($actor);

    $query = dashboardQuery(['row_mode' => 'bogus']);

    $this->getJson('/api/request-management/report/dashboard?'.http_build_query($query))
        ->assertStatus(422)
        ->assertJsonValidationErrors('row_mode');
});

// ---------------------------------------------------------------------------
// AC-003 — applied echoes the received filters exactly
// ---------------------------------------------------------------------------

it('applied reflects exactly the filters received (AC-003)', function () {
    $categories = dashboardCategoryTree();
    $actor = dashboardActorWith(['statistics', 'viewAll']);
    Sanctum::actingAs($actor);

    $selectedKeys = [(string) $categories['gol']->id, (string) $categories['consulenza']->id];
    $query = dashboardQuery(['category_keys' => $selectedKeys, 'row_mode' => 'total_only']);

    $response = $this->getJson('/api/request-management/report/dashboard?'.http_build_query($query))->assertOk();

    // `operator_keys` joined the echo in spec 0108 and `site_keys` in spec
    // 0112 (data_contract): a null says "every operator"/"every Sede", the
    // meaning an ABSENT selection carries (0108 D-2, 0112 D-4).
    $response->assertJsonPath('data.applied', [
        'date_from' => '2026-09-01',
        'date_to' => '2026-09-30',
        'category_keys' => $selectedKeys,
        'row_mode' => 'total_only',
        'operator_keys' => null,
        'site_keys' => null,
    ]);
});

// ---------------------------------------------------------------------------
// AC-013 — routing: dashboard must not be swallowed by the {quote} wildcard
// ---------------------------------------------------------------------------

it('resolves to its own controller, declared before the {quote} wildcard (AC-013)', function () {
    $routes = collect(Route::getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/request-management'))
        ->values();

    $dashboardIndex = $routes->search(fn ($route) => $route->uri() === 'api/request-management/report/dashboard');
    $showIndex = $routes->search(fn ($route) => $route->uri() === 'api/request-management/{quote}' && in_array('GET', $route->methods(), true));

    expect($dashboardIndex)->not->toBeFalse()
        ->and($showIndex)->not->toBeFalse()
        ->and($dashboardIndex)->toBeLessThan($showIndex);

    expect($routes[$dashboardIndex]->getActionName())->toContain('RequestManagementDashboardController');
});

it('a real HTTP round-trip actually resolves the dashboard, never the {quote} wildcard (AC-013)', function () {
    dashboardCategoryTree();
    $actor = dashboardActorWith(['statistics', 'viewAll']);
    Sanctum::actingAs($actor);

    $response = $this->getJson('/api/request-management/report/dashboard?'.http_build_query(dashboardQuery()))
        ->assertOk();

    $response->assertJsonStructure(['data' => ['summary', 'categories']])
        ->assertJsonMissingPath('data.export_run');
});

// ---------------------------------------------------------------------------
// AC-014 — no throttle
// ---------------------------------------------------------------------------

it('never applies throttle middleware to the dashboard route (AC-014)', function () {
    $route = collect(Route::getRoutes())->first(fn ($route) => $route->uri() === 'api/request-management/report/dashboard');

    expect($route)->not->toBeNull();

    $throttled = collect($route->gatherMiddleware())->contains(fn (string $middleware) => str_starts_with($middleware, 'throttle'));
    expect($throttled)->toBeFalse();
});
