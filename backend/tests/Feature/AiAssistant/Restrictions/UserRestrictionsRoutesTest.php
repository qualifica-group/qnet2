<?php

use App\Models\AiRestriction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

const USERS_URL = '/api/ai-assistant/restrictions/users';

beforeEach(function () {
    $this->admin = ais_super_admin();
    Sanctum::actingAs($this->admin);
});

/** The four overrides of a save, `null` for each not named. */
function air_overrides(array $set = []): array
{
    return $set + ['read' => null, 'create' => null, 'update' => null, 'delete' => null];
}

// AC-004
it('answers 401 without a token and 403 to who is not super-admin, on both routes', function () {
    app('auth')->forgetGuards();
    $this->getJson(USERS_URL)->assertUnauthorized();

    $hr = air_user('hr');
    Sanctum::actingAs($hr);
    $this->getJson(USERS_URL)->assertForbidden();
    $this->putJson(USERS_URL, ['items' => [['id' => $hr->id, 'overrides' => air_overrides(['delete' => true])]]])->assertForbidden();
    expect(AiRestriction::query()->count())->toBe(0);
});

it('lists the active people by name, without super-admin and technical users, with roles and the state of each action', function () {
    air_forbid_role('hr', ['read']);
    $anna = air_user('hr', 'sales');
    $anna->update(['name' => 'Anna']);
    $bruno = air_user('sales');
    $bruno->update(['name' => 'Bruno']);
    air_user('hr')->update(['is_active' => false]);
    air_user('hr')->forceFill(['is_service_account' => true])->save();
    air_set_user($anna, ['read' => false, 'create' => true]);
    AiRestriction::query()->where('user_id', $anna->id)->update(['updated_by_id' => $this->admin->id]);

    $items = $this->getJson(USERS_URL)->assertOk()->json('data.items');

    expect(array_column($items, 'name'))->toBe(['Anna', 'Bruno'])
        ->and($items[0]['roles'])->toBe(['hr', 'sales'])
        ->and($items[0]['actions']['read'])->toBe(['forbidden' => false, 'inherited' => true, 'override' => false])
        ->and($items[0]['actions']['create'])->toBe(['forbidden' => true, 'inherited' => false, 'override' => true])
        ->and($items[0]['actions']['delete'])->toBe(['forbidden' => false, 'inherited' => false, 'override' => null])
        ->and($items[0]['updated_by'])->toBe(['id' => $this->admin->id, 'name' => 'Ada Admin'])
        ->and($items[1]['actions']['read'])->toBe(['forbidden' => false, 'inherited' => false, 'override' => null])
        ->and($items[1]['updated_at'])->toBeNull();
});

it('shows the drag in the effective state but not in the inherited one', function () {
    air_forbid_role('hr', ['read']);
    air_user('hr');

    $actions = $this->getJson(USERS_URL)->assertOk()->json('data.items.0.actions');

    expect($actions['delete'])->toBe(['forbidden' => true, 'inherited' => false, 'override' => null])
        ->and($actions['read'])->toBe(['forbidden' => true, 'inherited' => true, 'override' => null]);
});

it('does not run a query for each person', function () {
    air_forbid_role('hr', ['delete']);
    foreach (range(1, 8) as $n) {
        $user = air_user('hr', 'sales');
        air_set_user($user, ['create' => true]);
        AiRestriction::query()->where('user_id', $user->id)->update(['updated_by_id' => $this->admin->id]);
    }

    DB::enableQueryLog();
    $this->getJson(USERS_URL)->assertOk();
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queries)->toBeLessThanOrEqual(12);
});

it('saves the own settings, answers every person, and "Torna al gruppo" empties the row but keeps it', function () {
    air_forbid_role('hr', ['delete']);
    $anna = air_user('hr');

    $this->putJson(USERS_URL, ['items' => [['id' => $anna->id, 'overrides' => air_overrides(['delete' => false, 'create' => true])]]])->assertOk()
        ->assertJsonPath('data.items.0.actions.delete', ['forbidden' => false, 'inherited' => true, 'override' => false])
        ->assertJsonPath('data.items.0.actions.create.override', true)
        ->assertJsonPath('data.items.0.updated_by.id', $this->admin->id);

    $this->putJson(USERS_URL, ['items' => [['id' => $anna->id, 'overrides' => air_overrides()]]])->assertOk()
        ->assertJsonPath('data.items.0.actions.delete', ['forbidden' => true, 'inherited' => true, 'override' => null])
        ->assertJsonPath('data.items.0.updated_by.id', $this->admin->id);
    expect(AiRestriction::query()->where('user_id', $anna->id)->count())->toBe(1);
});

it('creates no row for a person sent with every setting null and no row', function () {
    $anna = air_user('hr');

    $this->putJson(USERS_URL, ['items' => [['id' => $anna->id, 'overrides' => air_overrides()]]])->assertOk();

    expect(AiRestriction::query()->count())->toBe(0);
});

it('lets the own list of the person reflect what was saved', function () {
    air_forbid_role('hr', ['delete']);
    $anna = air_user('hr');
    $this->putJson(USERS_URL, ['items' => [['id' => $anna->id, 'overrides' => air_overrides(['delete' => false, 'update' => true])]]])->assertOk();

    Sanctum::actingAs($anna->fresh());

    $this->getJson('/api/auth/me/ai-restrictions')->assertOk()->assertJsonPath('data.forbidden', ['update']);
});

it('refuses with 422 and saves nothing: unknown id, super-admin, technical, inactive, unknown key, bad value, bad shape', function (Closure $payload) {
    $anna = air_user('hr');
    $technical = air_user();
    $technical->forceFill(['is_service_account' => true])->save();
    $inactive = air_user();
    $inactive->update(['is_active' => false]);

    $this->putJson(USERS_URL, $payload($anna, $technical, $inactive, $this->admin))->assertUnprocessable();

    expect(AiRestriction::query()->count())->toBe(0);
})->with([
    'unknown id' => [fn ($a) => ['items' => [['id' => $a->id, 'overrides' => air_overrides(['delete' => true])], ['id' => 99999, 'overrides' => air_overrides()]]]],
    'super-admin' => [fn ($a, $t, $i, $admin) => ['items' => [['id' => $a->id, 'overrides' => air_overrides(['delete' => true])], ['id' => $admin->id, 'overrides' => air_overrides(['delete' => true])]]]],
    'super-admin, id sent as text' => [fn ($a, $t, $i, $admin) => ['items' => [['id' => (string) $admin->id, 'overrides' => air_overrides(['delete' => true])]]]],
    'technical user' => [fn ($a, $t) => ['items' => [['id' => $a->id, 'overrides' => air_overrides(['delete' => true])], ['id' => $t->id, 'overrides' => air_overrides()]]]],
    'inactive user' => [fn ($a, $t, $i) => ['items' => [['id' => $a->id, 'overrides' => air_overrides(['delete' => true])], ['id' => $i->id, 'overrides' => air_overrides()]]]],
    'unknown key' => [fn ($a) => ['items' => [['id' => $a->id, 'overrides' => air_overrides(['export' => true])]]]],
    'missing key' => [fn ($a) => ['items' => [['id' => $a->id, 'overrides' => ['read' => null, 'create' => null, 'update' => null]]]]],
    'not a boolean' => [fn ($a) => ['items' => [['id' => $a->id, 'overrides' => air_overrides(['delete' => 'maybe'])]]]],
    'empty items' => [fn () => ['items' => []]],
    'repeated id' => [fn ($a) => ['items' => [['id' => $a->id, 'overrides' => air_overrides()], ['id' => $a->id, 'overrides' => air_overrides()]]]],
]);

// AC-005
it('writes the history with author and values before and after, and nothing in the history of the person', function () {
    $anna = air_user('hr');
    $before = Activity::query()->where('subject_type', 'user')->count();

    $this->putJson(USERS_URL, ['items' => [['id' => $anna->id, 'overrides' => air_overrides(['delete' => true])]]])->assertOk();
    $this->putJson(USERS_URL, ['items' => [['id' => $anna->id, 'overrides' => air_overrides(['delete' => false])]]])->assertOk();

    $rows = Activity::query()->where('subject_type', 'ai_restriction')->orderBy('id')->get();

    expect($rows)->toHaveCount(2)
        ->and($rows->last()->causer_id)->toBe($this->admin->id)
        ->and($rows->last()->properties['old']['delete_forbidden'])->toBeTrue()
        ->and($rows->last()->properties['attributes']['delete_forbidden'])->toBeFalse()
        ->and(Activity::query()->where('subject_type', 'user')->count())->toBe($before)
        ->and(User::query()->findOrFail($anna->id)->is_active)->toBeTrue();
});
