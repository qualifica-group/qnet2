<?php

use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Permissions and navigation entry of the `time-entries` resource (spec 0122,
| D-8, AC-027)
|--------------------------------------------------------------------------
*/

// REQUIREMENT CHANGED (spec 0444, D-1): `exportActiveUsers` is the tenth.
// REQUIREMENT CHANGED (spec 0460, D-4): `viewCost` is the eleventh.
it('AC-027: permissions:sync creates exactly the 11 time-entries.* permissions of D-8, spec 0444 and spec 0460', function () {
    $this->artisan('permissions:sync')->assertSuccessful();

    foreach (['viewAny', 'view', 'create', 'update', 'delete', 'export', 'exportMonthly', 'exportActiveUsers', 'manageAll', 'viewAll', 'viewCost'] as $ability) {
        expect(Permission::query()->where('name', "time-entries.{$ability}")->exists())
            ->toBeTrue("missing permission time-entries.{$ability}");
    }

    // No `import`/`viewActivity`: the module never uses either (BasePolicy's
    // abilities() override in TimeEntryPolicy).
    expect(Permission::query()->where('name', 'like', 'time-entries.%')->count())->toBe(11);
});

it('AC-027: the time-entries navigation entry requires time-entries.viewAny', function () {
    $item = collect(config('navigation.items'))->firstWhere('key', 'time-entries');

    expect($item)->not->toBeNull()
        ->and($item['permission'])->toBe('time-entries.viewAny')
        ->and($item['route'])->toBe('/time-entries');

    expect(app(NavigationService::class)->permissions())->toContain('time-entries.viewAny');
});

it('offers the Segnatempo as its own area of the role form, with all 11 permissions', function () {
    $this->artisan('permissions:sync')->assertSuccessful();
    $actor = User::factory()->create();
    $actor->givePermissionTo('roles.viewAny');
    Sanctum::actingAs($actor);

    $area = collect($this->getJson('/api/authorization/permission-catalogue')->assertOk()->json('data.areas'))
        ->firstWhere('key', 'time-entries');

    expect($area)->not->toBeNull()
        ->and($area['label_key'])->toBe('navigation.timeEntries')
        ->and($area['resources'])->toHaveCount(1)
        ->and($area['resources'][0]['resource'])->toBe('time-entries')
        ->and(collect($area['resources'][0]['permissions'])->pluck('name'))->toHaveCount(11)
        ->toContain('time-entries.manageAll', 'time-entries.viewAll', 'time-entries.exportMonthly', 'time-entries.exportActiveUsers', 'time-entries.viewCost');
});
