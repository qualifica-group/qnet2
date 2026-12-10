<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Restrictions;

use App\Enums\AiAction;
use App\Models\AiRestriction;
use App\Models\Role;
use App\Models\User;
use App\Services\RoleAssignmentGuard;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The restrictions of the AI (spec 0457). `states()` is the only place of the rule D-4; the own list of a
 * person, the list of the people and the answers of the pages all read it. The restrictions never change
 * a permission of QNET2: they only narrow what the AI may do for the person.
 */
class AiRestrictionService
{
    /**
     * The actions forbidden to the person, in the order of the enum; empty for a super-admin.
     *
     * @return list<string>
     */
    public function forbiddenFor(User $user): array
    {
        if ($user->hasRole(RoleAssignmentGuard::PRIVILEGED_ROLE)) {
            return [];
        }

        $roleRows = AiRestriction::query()->whereIn('role_id', $user->roles()->pluck('roles.id'))->get();
        $own = AiRestriction::query()->where('user_id', $user->id)->first();

        return $this->forbidden($this->states($own, $roleRows));
    }

    /**
     * Rule D-4, for each action: the setting of the person if there is one, else forbidden when at least one role
     * forbids it, else free; a forbidden reading forbids the four. `inherited` is the role side without the drag.
     *
     * @param  Collection<int, AiRestriction>  $roleRows  the rows of the roles of the person
     * @return array<string, array{forbidden: bool, inherited: bool, override: bool|null}>
     */
    public function states(?AiRestriction $own, Collection $roleRows): array
    {
        $states = [];
        foreach (AiAction::cases() as $action) {
            $override = $own?->{$action->column()};
            $inherited = $roleRows->contains(fn (AiRestriction $row): bool => $row->{$action->column()} === true);
            $states[$action->value] = ['forbidden' => $override ?? $inherited, 'inherited' => $inherited, 'override' => $override];
        }

        if ($states[AiAction::Read->value]['forbidden']) {
            foreach ($states as &$state) {
                $state['forbidden'] = true;
            }
        }

        return $states;
    }

    /**
     * @return Collection<int, array{id: int, name: string, forbidden: list<string>, updated_at: string|null, updated_by: array{id: int, name: string}|null}>
     */
    public function roleItems(): Collection
    {
        $rows = AiRestriction::query()->whereNotNull('role_id')->with('updatedBy:id,name')->get()->keyBy('role_id');

        return $this->rolesWithoutSuperAdmin()->map(fn (Role $role): array => [
            'id' => $role->id,
            'name' => $role->name,
            // Only what is saved (D-5): what the reading drags is not kept
            'forbidden' => $this->savedForbidden($rows->get($role->id)),
        ] + $this->authorship($rows->get($role->id)));
    }

    /**
     * @param  list<array{id: int, forbidden: list<string>}>  $items
     */
    public function saveRoles(array $items, User $actor): void
    {
        // One transaction: all the rows or none
        DB::transaction(function () use ($items, $actor): void {
            foreach ($items as $item) {
                $values = array_map(fn (AiAction $action): ?bool => in_array($action->value, $item['forbidden'], true) ? true : null, AiAction::cases());
                $this->saveRow(['role_id' => $item['id']], array_combine(AiAction::values(), $values), $actor);
            }
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function userItems(): Collection
    {
        $users = User::query()->excludingServiceAccounts()->where('is_active', true)
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', RoleAssignmentGuard::PRIVILEGED_ROLE))
            ->with('roles:id,name')->orderBy('name')->get();
        $rows = AiRestriction::query()->with('updatedBy:id,name')->get();
        $own = $rows->whereNotNull('user_id')->keyBy('user_id');
        // toBase: Eloquent's `only` filters by primary key, not by the key of the map
        $roleRows = $rows->whereNotNull('role_id')->keyBy('role_id')->toBase();

        return $users->map(fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'roles' => $user->roles->pluck('name')->sort()->values()->all(),
            'actions' => $this->states($own->get($user->id), $roleRows->only($user->roles->modelKeys())),
        ] + $this->authorship($own->get($user->id)));
    }

    /**
     * @param  list<array{id: int, overrides: array<string, bool|null>}>  $items
     */
    public function saveUsers(array $items, User $actor): void
    {
        DB::transaction(function () use ($items, $actor): void {
            foreach ($items as $item) {
                $this->saveRow(['user_id' => $item['id']], array_map(fn (mixed $value): ?bool => $value === null ? null : (bool) $value, $item['overrides']), $actor);
            }
        });
    }

    /**
     * Writes the settings of one subject. A subject without a row and without settings gets none; an existing row
     * stays when emptied. Author and date change only when a value does.
     *
     * @param  array{role_id: int}|array{user_id: int}  $subject
     * @param  array<string, bool|null>  $values  by action
     */
    private function saveRow(array $subject, array $values, User $actor): void
    {
        // Locked until commit, as the settings row: two saves of the same subject never compare with a copy the other is changing
        $row = AiRestriction::query()->lockForUpdate()->firstOrNew($subject);
        $row->fill(array_combine(array_map(fn (string $action): string => AiAction::from($action)->column(), array_keys($values)), $values));

        if (! $row->exists && count(array_filter($values, fn (?bool $value): bool => $value !== null)) === 0) {
            return;
        }

        if (! $row->exists || $row->isDirty()) {
            $row->updated_by_id = $actor->id;
            $row->save();
        }
    }

    /**
     * @return list<string>
     */
    private function savedForbidden(?AiRestriction $row): array
    {
        return $row === null ? [] : array_values(array_filter(AiAction::values(), fn (string $action): bool => $row->{AiAction::from($action)->column()} === true));
    }

    /**
     * @param  array<string, array{forbidden: bool, inherited: bool, override: bool|null}>  $states
     * @return list<string>
     */
    private function forbidden(array $states): array
    {
        return array_values(array_filter(AiAction::values(), fn (string $action): bool => $states[$action]['forbidden']));
    }

    /**
     * @return array{updated_at: string|null, updated_by: array{id: int, name: string}|null}
     */
    private function authorship(?AiRestriction $row): array
    {
        return [
            'updated_at' => $row?->updated_at?->toIso8601String(),
            'updated_by' => $row?->updatedBy === null ? null : ['id' => $row->updatedBy->id, 'name' => $row->updatedBy->name],
        ];
    }

    /**
     * @return Collection<int, Role>
     */
    private function rolesWithoutSuperAdmin(): Collection
    {
        return Role::query()->where('name', '!=', RoleAssignmentGuard::PRIVILEGED_ROLE)->orderBy('name')->get(['id', 'name']);
    }
}
