<?php

use App\Models\AiRestriction;
use App\Models\Role;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

/*
|--------------------------------------------------------------------------
| AI restrictions helpers (spec 0457)
|--------------------------------------------------------------------------
| Shared by tests/Feature/AiAssistant/Restrictions/*: a helper used by more than one file lives here.
*/

/** A user with the given roles (created on demand). */
function air_user(string ...$roles): User
{
    $user = User::factory()->create();
    foreach ($roles as $role) {
        Role::findOrCreate($role, 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->assignRole($role);
    }

    return $user;
}

/** Forbids the given actions to a role (`['delete']`), as the page would save them. */
function air_forbid_role(string $role, array $actions): AiRestriction
{
    $row = Role::findOrCreate($role, 'web');

    return AiRestriction::query()->create(['role_id' => $row->id] + air_columns(array_fill_keys($actions, true)));
}

/** Sets the own settings of a user: `['read' => false, 'delete' => true]`. */
function air_set_user(User $user, array $overrides): AiRestriction
{
    return AiRestriction::query()->create(['user_id' => $user->id] + air_columns($overrides));
}

/** @return array<string, bool|null> */
function air_columns(array $values): array
{
    $columns = [];
    foreach ($values as $action => $value) {
        $columns["{$action}_forbidden"] = $value;
    }

    return $columns;
}

/** A real token of an MCP link, as the connector holds it. */
function air_mcp_token(User $user): string
{
    [$key, $credential] = openLinkFor($user);

    return callWithToken('POST', '/api/mcp/links/exchange', $key, ['credential' => $credential])->assertOk()->json('data.token');
}
