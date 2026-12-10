<?php

use App\Models\AiRestriction;
use App\Models\Role;
use App\Services\AiAssistant\Restrictions\AiRestrictionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

const ALL_ACTIONS = ['read', 'create', 'update', 'delete'];

// AC-001: the rule (D-4), roles only here; the person's own settings are in OwnSettingsRuleTest.
it('lets everything through when no row exists', function () {
    expect(app(AiRestrictionService::class)->forbiddenFor(air_user('hr')))->toBe([]);
});

it('forbids what one role forbids, in the order read, create, update, delete', function (array $forbidden, array $expected) {
    air_forbid_role('hr', $forbidden);

    expect(app(AiRestrictionService::class)->forbiddenFor(air_user('hr')))->toBe($expected);
})->with([
    'delete' => [['delete'], ['delete']],
    'create and delete' => [['delete', 'create'], ['create', 'delete']],
    'update' => [['update'], ['update']],
    'read drags the other three' => [['read'], ALL_ACTIONS],
    'read with delete' => [['read', 'delete'], ALL_ACTIONS],
]);

it('forbids an action when at least one of several roles forbids it', function () {
    air_forbid_role('hr', ['delete']);
    air_forbid_role('sales', ['create']);
    Role::query()->firstOrCreate(['name' => 'free']);

    expect(app(AiRestrictionService::class)->forbiddenFor(air_user('hr', 'sales', 'free')))->toBe(['create', 'delete'])
        ->and(app(AiRestrictionService::class)->forbiddenFor(air_user('free')))->toBe([]);
});

it('drags everything when one of several roles forbids the reading', function () {
    air_forbid_role('hr', ['read']);

    expect(app(AiRestrictionService::class)->forbiddenFor(air_user('hr', 'sales')))->toBe(ALL_ACTIONS);
});

it('never restricts a super-admin, whatever rows exist', function () {
    air_forbid_role('super-admin', ['read']);
    air_forbid_role('hr', ['read']);

    expect(app(AiRestrictionService::class)->forbiddenFor(air_user('super-admin', 'hr')))->toBe([]);
});

it('ignores a row whose flags are all null', function () {
    air_forbid_role('hr', []);

    expect(AiRestriction::query()->count())->toBe(1)
        ->and(app(AiRestrictionService::class)->forbiddenFor(air_user('hr')))->toBe([]);
});

// AC-002: permanence for roles.
it('gives a new member the restriction at once and drops the rows with the role', function () {
    air_forbid_role('hr', ['delete']);
    $user = air_user();
    expect(app(AiRestrictionService::class)->forbiddenFor($user))->toBe([]);

    $user->assignRole('hr');
    expect(app(AiRestrictionService::class)->forbiddenFor($user->fresh()))->toBe(['delete']);

    Role::query()->where('name', 'hr')->firstOrFail()->delete();
    expect(AiRestriction::query()->count())->toBe(0);
});
