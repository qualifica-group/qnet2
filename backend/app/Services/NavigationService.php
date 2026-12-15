<?php

namespace App\Services;

use App\Models\User;
use App\Services\Navigation\ParentCategoryMenuItems;
use App\Services\TimeEntries\TimeEntrySubordinateResolver;

class NavigationService
{
    public function __construct(
        private readonly TimeEntrySubordinateResolver $subordinates,
        private readonly ParentCategoryMenuItems $parentCategoryMenu,
    ) {}

    /**
     * Build the navigation tree visible to the given user.
     *
     * @return array<int, array<string, mixed>>
     */
    public function for(User $user): array
    {
        return $this->filter(config('navigation.items', []), $user);
    }

    /**
     * Prune an already-filtered tree to the given item keys (spec 0317): an
     * item stays when assigned or when a descendant does; sections and groups
     * left without children are dropped.
     *
     * @param  array<int, array<string, mixed>>  $tree
     * @param  array<int, string>  $keys
     * @return array<int, array<string, mixed>>
     */
    public function prune(array $tree, array $keys): array
    {
        $kept = [];

        foreach ($tree as $item) {
            // Spec 0439: the generated parent category entries go with their assigned item.
            $children = isset($item[ParentCategoryMenuItems::CONFIG_KEY]) && in_array($item['key'], $keys, true)
                ? $item['children']
                : $this->prune($item['children'] ?? [], $keys);

            if ($children === [] && ! (in_array($item['key'], $keys, true) && ! empty($item['route']))) {
                continue;
            }

            $item['children'] = $children;
            $kept[] = $item;
        }

        return $kept;
    }

    /**
     * All distinct permissions referenced by the navigation config.
     *
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return array_values(array_unique(
            $this->collectPermissions(config('navigation.items', []))
        ));
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, string>
     */
    private function collectPermissions(array $items): array
    {
        $permissions = [];

        foreach ($items as $item) {
            if (! empty($item['permission'])) {
                $permissions[] = $item['permission'];
            }

            if (! empty($item['children'])) {
                $permissions = array_merge(
                    $permissions,
                    $this->collectPermissions($item['children'])
                );
            }
        }

        return $permissions;
    }

    /**
     * Recursively keep only the items the user is allowed to see.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function filter(array $items, User $user): array
    {
        $visible = [];

        foreach ($items as $item) {
            if (! $this->isAllowed($item, $user)) {
                continue;
            }

            $children = $this->filter($item['children'] ?? [], $user);

            if (isset($item[ParentCategoryMenuItems::CONFIG_KEY])) {
                $children = [...$children, ...$this->parentCategoryMenu->for($item, $user)];
            }

            // A group (no own route) whose children are all hidden is dropped.
            if (empty($item['route'] ?? null) && ! empty($item['children'] ?? null) && empty($children)) {
                continue;
            }

            // Server-side gating hints only: not part of the payload.
            unset($item['open_to_managers'], $item['feature']);
            $item['children'] = $children;
            $visible[] = $item;
        }

        return $visible;
    }

    /**
     * A `feature` is a config key, or `[class, method]` of a service that answers from saved settings.
     * Public: the public guides (spec 0461) hide the guides of switched-off items the same way.
     *
     * @param  string|array{0: class-string, 1: string}  $feature
     */
    public static function featureEnabled(string|array $feature): bool
    {
        return is_array($feature) ? (bool) app($feature[0])->{$feature[1]}() : (bool) config($feature);
    }

    /**
     * An item with no permission is public to authenticated users. An
     * additional, optional `role` (spec 0013) gates the item to users holding
     * that Spatie role — combined with the permission check (both must pass).
     * `open_to_managers` (spec 0309) also opens the item to anyone with at
     * least one active subordinate in the org chart, permission or not.
     * `feature` (spec 0347 D-16) hides the item while its config switch is off.
     */
    private function isAllowed(array $item, User $user): bool
    {
        if (isset($item['feature']) && ! self::featureEnabled($item['feature'])) {
            return false;
        }

        $permission = $item['permission'] ?? null;
        $role = $item['role'] ?? null;

        $permissionAllowed = $permission === null
            || $user->can($permission)
            || (! empty($item['open_to_managers']) && $this->subordinates->descendantIds($user->id) !== []);
        $roleAllowed = $role === null || $user->hasRole($role);

        return $permissionAllowed && $roleAllowed;
    }
}
