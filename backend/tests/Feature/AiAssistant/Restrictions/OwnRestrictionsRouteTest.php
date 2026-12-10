<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(fn () => config(['mcp-link.release_commit' => 'abc1234']));

// AC-003: GET auth/me/ai-restrictions.
it('answers 401 without a token', function () {
    $this->getJson('/api/auth/me/ai-restrictions')->assertUnauthorized();
});

it('answers the effective list of the caller and nothing else', function () {
    air_forbid_role('hr', ['delete', 'create']);
    Sanctum::actingAs(air_user('hr'));

    $this->getJson('/api/auth/me/ai-restrictions')->assertOk()
        ->assertExactJson(['success' => true, 'message' => 'OK', 'data' => ['forbidden' => ['create', 'delete']]]);
});

it('answers an empty list without restrictions and all four with the reading forbidden', function () {
    Sanctum::actingAs(air_user('free'));
    $this->getJson('/api/auth/me/ai-restrictions')->assertOk()->assertJsonPath('data.forbidden', []);

    air_forbid_role('hr', ['read']);
    Sanctum::actingAs(air_user('hr'));
    $this->getJson('/api/auth/me/ai-restrictions')->assertOk()->assertJsonPath('data.forbidden', ['read', 'create', 'update', 'delete']);
});

it('works without the assistant permission and ignores every parameter', function () {
    air_forbid_role('hr', ['delete']);
    $hr = air_user('hr');
    $other = air_user('free');
    expect($hr->getAllPermissions())->toHaveCount(0);
    Sanctum::actingAs($hr);

    $this->getJson('/api/auth/me/ai-restrictions?user_id='.$other->id.'&role=free&forbidden=none')->assertOk()
        ->assertJsonPath('data.forbidden', ['delete']);
});

it('works with a real token of an MCP link', function () {
    air_forbid_role('hr', ['update']);
    $token = air_mcp_token(air_user('hr'));

    callWithToken('GET', '/api/auth/me/ai-restrictions', $token)->assertOk()->assertJsonPath('data.forbidden', ['update']);
});

it('does not reveal where a restriction comes from', function () {
    air_forbid_role('hr', ['delete']);
    Sanctum::actingAs(air_user('hr'));

    $body = json_encode($this->getJson('/api/auth/me/ai-restrictions')->json('data'));

    expect($body)->toBe('{"forbidden":["delete"]}');
});

it('applies the restrictions of the impersonated person during an impersonation', function () {
    air_forbid_role('hr', ['delete']);
    $actor = air_user('super-admin');
    $actor->givePermissionTo(Permission::findOrCreate('users.impersonate'));
    $target = air_user('hr');

    $token = $actor->createToken('api')->plainTextToken;
    $impersonation = callWithToken('POST', "/api/users/{$target->id}/impersonate", $token)->assertOk()->json('data.token');

    callWithToken('GET', '/api/auth/me/ai-restrictions', $impersonation)->assertOk()->assertJsonPath('data.forbidden', ['delete']);
    expect(User::query()->count())->toBe(2);
});
