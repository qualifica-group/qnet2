<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function navSection(string $key): ?array
{
    return collect(test()->getJson('/api/navigation')->json('data'))->firstWhere('key', $key);
}

function navChildKeys(?array $section): array
{
    return collect(data_get($section, 'children', []))->pluck('key')->all();
}

// REQUIREMENT CHANGED (spec 0348): the "request-imports" entry joins the develop section.
// REQUIREMENT CHANGED (spec 0433): the "ai-assistant-settings" entry joins it, for the super-admin only.
// REQUIREMENT CHANGED (spec 0433, costs page): the "ai-assistant-costs" entry follows the settings one.
// REQUIREMENT CHANGED (spec 0440): the "system-settings" entry joins it, after migrations (merge with staging: 7 -> 9 children).
// REQUIREMENT CHANGED (AI settings group, 2026-12-10): the two AI assistant entries move to Configurazione (9 -> 7 children).
// REQUIREMENT CHANGED (2026-12-11): the AI settings group comes back to Develop, after workspaces (7 -> 8 children).
// REQUIREMENT CHANGED (2026-12-17): "migrations" is hidden while MIGRATIONS_ENABLED is off, the default (8 -> 7 children).
it('gives a super-admin the seven develop children in order, with the new /dev routes', function () {
    Role::query()->firstOrCreate(['name' => 'super-admin']);
    Permission::query()->firstOrCreate(['name' => 'api-clients.view', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    $user->givePermissionTo('api-clients.view');
    Sanctum::actingAs($user);

    $develop = navSection('develop');

    expect(navChildKeys($develop))->toBe(['system-settings', 'system-health', 'workspaces', 'develop-ai-assistant', 'request-imports', 'api-integrations', 'api-docs'])
        ->and(collect($develop['children'])->pluck('route')->all())
        ->toBe(['/dev/system-settings', '/dev/system-health', '/dev/workspaces', null, '/dev/request-imports', '/dev/api-clients', '/dev/api-docs']);
});

it('shows develop with only the API items to a user holding api-clients.view', function () {
    Permission::query()->firstOrCreate(['name' => 'api-clients.view', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('api-clients.view');
    Sanctum::actingAs($user);

    expect(navChildKeys(navSection('develop')))->toBe(['api-integrations', 'api-docs']);
});

it('hides the develop section from a user without permissions', function () {
    Sanctum::actingAs(User::factory()->create());

    expect(navSection('develop'))->toBeNull();
});

// REQUIREMENT CHANGED (spec 0318): the "Amministrazione" section is gone; the developer items
// must still live under Develop only, and Develop stays the last section.
it('lists the developer items under develop only', function () {
    Role::query()->firstOrCreate(['name' => 'super-admin']);
    Permission::query()->firstOrCreate(['name' => 'api-clients.view', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    $user->givePermissionTo('api-clients.view');
    Sanctum::actingAs($user);

    $outsideDevelop = collect(test()->getJson('/api/navigation')->json('data'))
        ->reject(fn (array $item): bool => $item['key'] === 'develop')
        ->all();

    expect(array_values(array_intersect(navigationNodeKeys($outsideDevelop)->all(), ['migrations', 'system-health', 'api-integrations', 'api-docs', 'workspaces'])))
        ->toBe([]);
});

it('places develop last', function () {
    $order = array_column(config('navigation.items'), 'key');

    expect(array_search('develop', $order, true))->toBe(count($order) - 1);
});
