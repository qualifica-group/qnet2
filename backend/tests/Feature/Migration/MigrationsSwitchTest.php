<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/*
| MIGRATIONS_ENABLED (config/migrations.php, 2026-12-17): the Migrazioni page
| switched off for the whole installation once the legacy migration is done.
| tests/Pest.php turns it on for this folder, so each test here starts from off.
*/

function migrationsSwitchSuperAdmin(): User
{
    Role::query()->firstOrCreate(['name' => 'super-admin']);
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    return $user;
}

beforeEach(function (): void {
    config(['migrations.enabled' => false]);
});

it('is off by default and says so in the public config', function (): void {
    $default = require config_path('migrations.php');

    expect($default['enabled'])->toBeFalse();

    $this->getJson('/api/config')->assertOk()->assertJsonPath('data.features.migrations', false);
});

it('tells the client when it is on', function (): void {
    config(['migrations.enabled' => true]);

    $this->getJson('/api/config')->assertOk()->assertJsonPath('data.features.migrations', true);
});

it('answers 404 on every migration endpoint to a super-admin when off', function (): void {
    Sanctum::actingAs(migrationsSwitchSuperAdmin());

    $this->getJson('/api/migrations')->assertNotFound()->assertJsonPath('success', false);
    $this->getJson('/api/migrations/plan')->assertNotFound();
    $this->putJson('/api/migrations/plan', [])->assertNotFound();
    $this->postJson('/api/migrations/mass-runs', [])->assertNotFound();
    $this->getJson('/api/migrations/users/columns')->assertNotFound();
    $this->getJson('/api/migrations/users/preview')->assertNotFound();
    $this->postJson('/api/migrations/users/import', [])->assertNotFound();
});

it('keeps 401 and 403 ahead of the switch', function (): void {
    $this->getJson('/api/migrations')->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/migrations')->assertForbidden();
});

it('hides the menu entry when off and shows it when on', function (): void {
    Sanctum::actingAs(migrationsSwitchSuperAdmin());
    $developKeys = fn (): array => collect(collect($this->getJson('/api/navigation')->json('data'))
        ->firstWhere('key', 'develop')['children'] ?? [])->pluck('key')->all();

    expect($developKeys())->not->toContain('migrations');

    config(['migrations.enabled' => true]);

    expect($developKeys())->toContain('migrations');
});
