<?php

use App\Models\AiRestriction;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

const ROLES_URL = '/api/ai-assistant/restrictions/roles';

beforeEach(function () {
    $this->admin = ais_super_admin();
    Sanctum::actingAs($this->admin);
});

// AC-004: management by the super-admin only.
it('answers 401 without a token and 403 to who is not super-admin, on both routes', function () {
    app('auth')->forgetGuards();
    $this->getJson(ROLES_URL)->assertUnauthorized();

    Sanctum::actingAs(air_user('hr'));
    $this->getJson(ROLES_URL)->assertForbidden();
    $this->putJson(ROLES_URL, ['items' => [['id' => Role::query()->where('name', 'hr')->value('id'), 'forbidden' => ['delete']]]])->assertForbidden();
    expect(AiRestriction::query()->count())->toBe(0);
});

it('lists the roles by name without super-admin, with the saved list and the author', function () {
    $hr = Role::query()->create(['name' => 'hr', 'guard_name' => 'web']);
    Role::query()->create(['name' => 'accounting', 'guard_name' => 'web']);
    AiRestriction::query()->create(['role_id' => $hr->id, 'delete_forbidden' => true, 'read_forbidden' => true, 'updated_by_id' => $this->admin->id]);

    $items = $this->getJson(ROLES_URL)->assertOk()->json('data.items');

    expect(array_column($items, 'name'))->toBe(['accounting', 'hr'])
        ->and($items[0])->toMatchArray(['forbidden' => [], 'updated_at' => null, 'updated_by' => null])
        ->and($items[1]['forbidden'])->toBe(['read', 'delete'])
        ->and($items[1]['updated_by'])->toBe(['id' => $this->admin->id, 'name' => 'Ada Admin'])
        ->and($items[1]['updated_at'])->toBeString();
});

it('does not run a query for each role', function () {
    foreach (range(1, 6) as $n) {
        $role = Role::query()->create(['name' => "role-{$n}", 'guard_name' => 'web']);
        AiRestriction::query()->create(['role_id' => $role->id, 'create_forbidden' => true, 'updated_by_id' => $this->admin->id]);
    }

    DB::enableQueryLog();
    $this->getJson(ROLES_URL)->assertOk();
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queries)->toBeLessThanOrEqual(10);
});

it('saves the rows sent, answers every role and keeps what the reading drags as it was sent', function () {
    $hr = Role::query()->create(['name' => 'hr', 'guard_name' => 'web']);
    $sales = Role::query()->create(['name' => 'sales', 'guard_name' => 'web']);

    $this->putJson(ROLES_URL, ['items' => [['id' => $hr->id, 'forbidden' => ['read', 'delete']]]])->assertOk()
        ->assertJsonPath('data.items.0.name', 'hr')
        ->assertJsonPath('data.items.0.forbidden', ['read', 'delete'])
        ->assertJsonPath('data.items.1.forbidden', []);

    $row = AiRestriction::query()->where('role_id', $hr->id)->firstOrFail();
    expect([$row->read_forbidden, $row->create_forbidden, $row->update_forbidden, $row->delete_forbidden])->toBe([true, null, null, true])
        ->and($row->updated_by_id)->toBe($this->admin->id)
        ->and(AiRestriction::query()->where('role_id', $sales->id)->exists())->toBeFalse();

    // Reopening the reading brings the other classes back as they were saved
    $this->putJson(ROLES_URL, ['items' => [['id' => $hr->id, 'forbidden' => ['delete']]]])->assertOk()
        ->assertJsonPath('data.items.0.forbidden', ['delete']);
    expect(AiRestriction::query()->count())->toBe(1);
});

it('saves the same action for two roles in one request', function () {
    $hr = Role::query()->create(['name' => 'hr', 'guard_name' => 'web']);
    $sales = Role::query()->create(['name' => 'sales', 'guard_name' => 'web']);

    $this->putJson(ROLES_URL, ['items' => [['id' => $hr->id, 'forbidden' => ['delete']], ['id' => $sales->id, 'forbidden' => ['create', 'delete']]]])->assertOk()
        ->assertJsonPath('data.items.0.forbidden', ['delete'])
        ->assertJsonPath('data.items.1.forbidden', ['create', 'delete']);
});

it('saves no row and no history when the second row fails while it is written', function () {
    $hr = Role::query()->create(['name' => 'hr', 'guard_name' => 'web']);
    $sales = Role::query()->create(['name' => 'sales', 'guard_name' => 'web']);
    AiRestriction::creating(fn (AiRestriction $row) => $row->role_id === $sales->id ? throw new RuntimeException('second row') : null);

    $this->putJson(ROLES_URL, ['items' => [['id' => $hr->id, 'forbidden' => ['delete']], ['id' => $sales->id, 'forbidden' => ['create']]]])->assertServerError();

    expect(AiRestriction::query()->count())->toBe(0)
        ->and(Activity::query()->where('subject_type', 'ai_restriction')->count())->toBe(0);
});

it('keeps the row, with author and date, when every setting is removed', function () {
    $hr = Role::query()->create(['name' => 'hr', 'guard_name' => 'web']);
    air_forbid_role('hr', ['delete']);

    $this->putJson(ROLES_URL, ['items' => [['id' => $hr->id, 'forbidden' => []]]])->assertOk()
        ->assertJsonPath('data.items.0.forbidden', [])
        ->assertJsonPath('data.items.0.updated_by.id', $this->admin->id);
    expect(AiRestriction::query()->where('role_id', $hr->id)->exists())->toBeTrue();
});

it('refuses with 422 and saves nothing: unknown role, super-admin, unknown action, bad shape', function (Closure $payload) {
    $hr = Role::query()->create(['name' => 'hr', 'guard_name' => 'web']);

    $this->putJson(ROLES_URL, $payload($hr))->assertUnprocessable();

    expect(AiRestriction::query()->count())->toBe(0);
})->with([
    'unknown id' => [fn ($hr) => ['items' => [['id' => $hr->id, 'forbidden' => ['delete']], ['id' => 99999, 'forbidden' => ['delete']]]]],
    'super-admin' => [fn ($hr) => ['items' => [['id' => $hr->id, 'forbidden' => ['delete']], ['id' => Role::query()->where('name', 'super-admin')->value('id'), 'forbidden' => ['delete']]]]],
    'unknown action' => [fn ($hr) => ['items' => [['id' => $hr->id, 'forbidden' => ['delete', 'export']]]]],
    'empty items' => [fn ($hr) => ['items' => []]],
    'missing items' => [fn ($hr) => []],
    'repeated id' => [fn ($hr) => ['items' => [['id' => $hr->id, 'forbidden' => ['delete']], ['id' => $hr->id, 'forbidden' => []]]]],
    'missing forbidden' => [fn ($hr) => ['items' => [['id' => $hr->id]]]],
]);

// AC-005: history.
it('writes the history with the author and the values before and after, the restriction as the subject', function () {
    $hr = Role::query()->create(['name' => 'hr', 'guard_name' => 'web']);
    $before = Activity::query()->where('subject_type', 'role')->count();

    $this->putJson(ROLES_URL, ['items' => [['id' => $hr->id, 'forbidden' => ['delete']]]])->assertOk();
    $this->putJson(ROLES_URL, ['items' => [['id' => $hr->id, 'forbidden' => ['create']]]])->assertOk();
    $this->putJson(ROLES_URL, ['items' => [['id' => $hr->id, 'forbidden' => ['create']]]])->assertOk();

    $rows = Activity::query()->where('subject_type', 'ai_restriction')->orderBy('id')->get();
    $update = $rows->last();

    expect($rows)->toHaveCount(2)
        ->and($rows->every(fn (Activity $row) => $row->causer_id === $this->admin->id))->toBeTrue()
        ->and($update->properties['old'])->toMatchArray(['delete_forbidden' => true, 'create_forbidden' => null])
        ->and($update->properties['attributes'])->toMatchArray(['delete_forbidden' => null, 'create_forbidden' => true])
        ->and(Activity::query()->where('subject_type', 'role')->count())->toBe($before);
});

// AC-006: a restriction changes no answer of the routes the pages use.
it('does not change the answers of the pages for a restricted person', function () {
    air_forbid_role('hr', ['read']);
    $hr = air_user('hr');
    Sanctum::actingAs($hr);
    $before = [$this->getJson('/api/auth/me/abilities')->json(), $this->getJson('/api/auth/me')->json()];

    AiRestriction::query()->delete();
    $after = [$this->getJson('/api/auth/me/abilities')->json(), $this->getJson('/api/auth/me')->json()];

    expect($before)->toBe($after);
});
