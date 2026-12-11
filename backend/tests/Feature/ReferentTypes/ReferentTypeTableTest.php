<?php

use App\Models\ReferentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

if (! function_exists('referentTypeUserWith')) {
    /**
     * @param  array<int, string>  $abilities
     */
    function referentTypeUserWith(array $abilities): User
    {
        foreach (['viewAny', 'view', 'create', 'update', 'delete', 'export', 'import'] as $ability) {
            Permission::findOrCreate("referent-types.{$ability}");
        }

        $user = User::factory()->create();

        foreach ($abilities as $ability) {
            $user->givePermissionTo("referent-types.{$ability}");
        }

        return $user;
    }
}

// ---------------------------------------------------------------------------
// AC-003 — columns config
// ---------------------------------------------------------------------------

it('returns the 3 columns in order with the declared flags, 403 without viewAny', function () {
    $actor = referentTypeUserWith([]);
    Sanctum::actingAs($actor);
    $this->getJson('/api/tables/referent-types/columns')->assertForbidden();

    $actor = referentTypeUserWith(['viewAny']);
    Sanctum::actingAs($actor);

    $data = $this->getJson('/api/tables/referent-types/columns')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->json('data');

    expect($data['resource'])->toBe('referent-types')
        ->and($data['defaultSort'])->toBe([['columnId' => 'name', 'direction' => 'asc']])
        ->and($data['defaultPagination']['limit'])->toBe(25)
        ->and($data['searchable'])->toBe(['name']);

    $ids = collect($data['columns'])->pluck('id')->all();
    expect($ids)->toBe(['id', 'name', 'created_at']);

    $columns = collect($data['columns'])->keyBy('id');
    expect($columns['name']['sortable'])->toBeTrue()
        ->and($columns['name']['filterType'])->toBe('text')
        ->and($columns['created_at']['filterType'])->toBe('date');
});

it('hides action keys the user has no permission for', function () {
    $actor = referentTypeUserWith(['viewAny', 'view']);
    Sanctum::actingAs($actor);

    $data = $this->getJson('/api/tables/referent-types/columns')->json('data');
    $actionKeys = collect($data['actions'])->pluck('key')->all();

    expect($actionKeys)->toContain('view')
        ->and($actionKeys)->not->toContain('edit')
        ->and($actionKeys)->not->toContain('delete');
});

// ---------------------------------------------------------------------------
// AC-003 — rows shape
// ---------------------------------------------------------------------------

it('rows expose id/name/created_at + per-row actions', function () {
    $actor = referentTypeUserWith(['viewAny', 'view', 'update', 'delete']);
    ReferentType::factory()->create(['name' => 'Finance']);
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/tables/referent-types/rows', ['startRow' => 0, 'endRow' => 25])->assertOk();
    $row = collect($response->json('items'))->firstWhere('name', 'Finance');

    expect($row)->not->toBeNull()
        ->and($row['actions'])->toEqualCanonicalizing(['view', 'delete']);
});

it('422 on the values endpoint when columnId is not filterable', function () {
    $actor = referentTypeUserWith(['viewAny']);
    Sanctum::actingAs($actor);

    // REQUIREMENT CHANGED (2026-12-11): `id` became filterable; `updated_at` is a real column the grid does not expose.
    $this->postJson('/api/tables/referent-types/values', ['columnId' => 'updated_at'])
        ->assertStatus(422)->assertJsonValidationErrors('columnId');
});

it('resolves distinct names via /values', function () {
    $actor = referentTypeUserWith(['viewAny']);
    ReferentType::factory()->create(['name' => 'Technical']);
    ReferentType::factory()->create(['name' => 'Legal']);
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/tables/referent-types/values', ['columnId' => 'name'])->assertOk();

    expect($response->json('data.values'))->toEqualCanonicalizing(['Technical', 'Legal']);
});
