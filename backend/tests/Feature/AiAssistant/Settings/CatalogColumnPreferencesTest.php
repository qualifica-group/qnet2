<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// Seam: the column choice of the three catalog grids of the settings page is stored per person by the shared
// tables/{domain}/preferences endpoints (ADR-0004), with the settings routes' rule: super-admin only.
const CATALOG_DOMAINS = ['ai-assistant-families', 'ai-assistant-models', 'ai-assistant-providers'];

it('saves and reads back the order and visibility of a catalog grid per person', function (string $domain) {
    $admin = ais_super_admin();
    Sanctum::actingAs($admin);
    $ids = array_column($this->getJson("/api/tables/{$domain}/columns")->assertOk()->json('data.columns'), 'id');
    $hidden = $ids[1];

    $this->postJson("/api/tables/{$domain}/preferences", ['columns' => [
        ['id' => $ids[0], 'visible' => true, 'order' => 1],
        ['id' => $hidden, 'visible' => false, 'order' => 0],
    ]])->assertOk();

    $config = $this->getJson("/api/tables/{$domain}/columns")->assertOk()->json('data');
    $byId = array_column($config['columns'], null, 'id');

    expect($config['customized'])->toBeTrue()
        ->and($byId[$hidden]['visible'])->toBeFalse()
        ->and(array_column($config['columns'], 'id')[0])->toBe($hidden);

    // Another person keeps the defaults.
    Sanctum::actingAs(tap(User::factory()->create(), fn (User $other) => $other->assignRole('super-admin')));
    expect($this->getJson("/api/tables/{$domain}/columns")->json('data.customized'))->toBeFalse();
})->with(CATALOG_DOMAINS);

it('starts the secondary columns of the models grid hidden and resets to that default', function () {
    Sanctum::actingAs(ais_super_admin());

    $columns = array_column($this->getJson('/api/tables/ai-assistant-models/columns')->json('data.columns'), 'visible', 'id');
    expect($columns['name'])->toBeTrue()
        ->and($columns['price_cache_read'])->toBeFalse()
        ->and($columns['tool_usage_7d'])->toBeFalse();

    $this->postJson('/api/tables/ai-assistant-models/preferences', ['columns' => [['id' => 'price_cache_read', 'visible' => true]]])->assertOk();
    $this->deleteJson('/api/tables/ai-assistant-models/preferences')->assertNoContent();

    expect($this->getJson('/api/tables/ai-assistant-models/columns')->json('data.customized'))->toBeFalse();
});

it('serves no rows and rejects a column the grid does not have', function () {
    Sanctum::actingAs(ais_super_admin());

    $this->postJson('/api/tables/ai-assistant-families/preferences', ['columns' => [['id' => 'secret', 'visible' => false]]])->assertUnprocessable();
    $this->postJson('/api/tables/ai-assistant-families/rows', ['startRow' => 0, 'endRow' => 10])->assertOk()->assertJsonPath('items', []);
});

it('answers 403 to a user who is not super-admin', function (string $domain) {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson("/api/tables/{$domain}/columns")->assertForbidden();
    $this->postJson("/api/tables/{$domain}/preferences", ['columns' => [['id' => 'name', 'visible' => false]]])->assertForbidden();
    $this->deleteJson("/api/tables/{$domain}/preferences")->assertForbidden();
})->with(CATALOG_DOMAINS);

it('answers 404 to an unknown domain of the same family', function () {
    Sanctum::actingAs(ais_super_admin());

    $this->postJson('/api/tables/ai-assistant-unknown/preferences', ['columns' => [['id' => 'name', 'visible' => false]]])->assertNotFound();
});
