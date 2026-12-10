<?php

use App\Models\AiRestriction;
use App\Models\Role;
use App\Services\AiAssistant\Restrictions\AiRestrictionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// AC-001 and AC-002 with the own settings of the person (ticket 02): the full table of cases.
it('applies the own setting first, in both directions, then the roles', function (array $roles, array $own, array $expected) {
    foreach ($roles as $role => $forbidden) {
        air_forbid_role($role, $forbidden);
    }
    $user = air_user(...array_keys($roles));
    if ($own !== []) {
        air_set_user($user, $own);
    }

    expect(app(AiRestrictionService::class)->forbiddenFor($user))->toBe($expected);
})->with([
    'no own setting, role forbids' => [['hr' => ['delete']], [], ['delete']],
    'own allows what the role forbids' => [['hr' => ['delete']], ['delete' => false], []],
    'own forbids what the role leaves free' => [['hr' => ['delete']], ['create' => true], ['create', 'delete']],
    'own allows, another role still forbids another action' => [['hr' => ['delete'], 'sales' => ['create']], ['delete' => false], ['create']],
    'own allows what only one of two roles forbids' => [['hr' => ['delete'], 'sales' => ['delete']], ['delete' => false], []],
    'own null leaves the roles' => [['hr' => ['update']], ['update' => null], ['update']],
    'role reading drags all' => [['hr' => ['read']], [], ['read', 'create', 'update', 'delete']],
    'own reopens the reading: the others return to their own state' => [['hr' => ['read', 'delete']], ['read' => false], ['delete']],
    'own reopens the reading with nothing else forbidden' => [['hr' => ['read']], ['read' => false], []],
    'own reopens the reading and forbids update' => [['hr' => ['read']], ['read' => false, 'update' => true], ['update']],
    'own forbids the reading' => [['hr' => []], ['read' => true], ['read', 'create', 'update', 'delete']],
    'own allows an action but the reading drags it' => [['hr' => ['read']], ['delete' => false], ['read', 'create', 'update', 'delete']],
    'own only, no role setting' => [['hr' => []], ['create' => true, 'update' => false], ['create']],
]);

it('keeps the exception when the role restriction is removed and put back', function () {
    $role = air_forbid_role('hr', ['delete']);
    $user = air_user('hr');
    air_set_user($user, ['delete' => false]);
    $service = app(AiRestrictionService::class);

    $role->update(['delete_forbidden' => null]);
    expect($service->forbiddenFor($user))->toBe([]);

    $role->update(['delete_forbidden' => true]);
    expect($service->forbiddenFor($user))->toBe([]);
});

it('keeps the exception when the person changes role', function () {
    air_forbid_role('hr', ['delete']);
    air_forbid_role('sales', ['delete']);
    $user = air_user('hr');
    air_set_user($user, ['delete' => false]);

    $user->syncRoles(['sales']);

    expect(app(AiRestrictionService::class)->forbiddenFor($user->fresh()))->toBe([])
        ->and(AiRestriction::query()->where('user_id', $user->id)->exists())->toBeTrue();
});

it('frees a person who becomes super-admin, whatever the settings, and keeps the row', function () {
    air_forbid_role('hr', ['read']);
    $user = air_user('hr');
    air_set_user($user, ['create' => true]);
    Role::findOrCreate('super-admin', 'web');

    $user->assignRole('super-admin');

    expect(app(AiRestrictionService::class)->forbiddenFor($user->fresh()))->toBe([])
        ->and(AiRestriction::query()->where('user_id', $user->id)->exists())->toBeTrue();
});

it('drops the settings with the person and keeps them when the person is deactivated', function () {
    $kept = air_user('hr');
    $gone = air_user('hr');
    air_set_user($kept, ['create' => true]);
    air_set_user($gone, ['create' => true]);

    $kept->update(['is_active' => false]);
    $gone->forceDelete();

    expect(AiRestriction::query()->where('user_id', $kept->id)->exists())->toBeTrue()
        ->and(AiRestriction::query()->where('user_id', $gone->id)->exists())->toBeFalse();
});

it('a new person with no row is free', function () {
    expect(app(AiRestrictionService::class)->forbiddenFor(air_user()))->toBe([]);
});
