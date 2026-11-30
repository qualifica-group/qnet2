<?php

declare(strict_types=1);

namespace App\Services\Navigation;

use App\Models\User;
use App\Tables\Shared\ActorParentCategories;
use App\Tables\Shared\LinkedCategoryGroups;
use Illuminate\Support\Collection;

/**
 * The sub-entries of a list page's menu item, one per parent category (spec
 * 0439): the legacy "Commesse ISO", "Commesse SOA"... pages, generated from
 * the data instead of written by hand. A config item opts in with
 * `parent_category_menu` (`module`, optional `usage_area`). The entries are
 * the ones the system settings page shows, in its order (spec 0440,
 * ParentCategoryMenuSettings), narrowed to the parent categories the user
 * works on in that module (same limit as the "Categoria madre" filter,
 * ActorParentCategories); each opens the list narrowed to that category. A
 * leading "Tutte" entry opens the whole list, as the legacy menus did.
 */
final class ParentCategoryMenuItems
{
    /** The config key of an item that gets these sub-entries. */
    public const string CONFIG_KEY = 'parent_category_menu';

    /** i18n label of the first entry, the whole list as before (the legacy "Tutte"). */
    public const string ALL_LABEL = 'navigation.allParentCategories';

    /** The list page's URL param naming the parent category (frontend `useParentCategoryPage`). */
    public const string ROUTE_PARAM = 'parent_category';

    public function __construct(
        private readonly ActorParentCategories $actorRoots,
        private readonly ParentCategoryMenuSettings $settings,
        private readonly LinkedCategoryGroups $groups,
    ) {}

    /**
     * @param  array<string, mixed>  $item  a config navigation item carrying CONFIG_KEY
     * @return array<int, array<string, mixed>>
     */
    public function for(array $item, User $user): array
    {
        // Step 1: the parent categories this menu shows to this user
        $roots = $this->roots($item, $user);

        if ($roots->isEmpty()) {
            return [];
        }

        // Step 2: "Tutte", then one entry each, opening the list narrowed to it
        $entries = $roots->map(fn (array $root): array => $this->entry(
            "{$item['key']}.parent-category.{$root['product_category_id']}",
            $root['name'],
            $item['route'].'?'.http_build_query([self::ROUTE_PARAM => $root['product_category_id']]),
            $root['name'],
        ));

        return [$this->entry("{$item['key']}.parent-category.all", self::ALL_LABEL, $item['route']), ...$entries];
    }

    /**
     * @return array<string, mixed>
     */
    private function entry(string $key, string $label, string $route, ?string $text = null): array
    {
        return [
            'key' => $key,
            'label' => $label,
            ...($text === null ? [] : ['text' => $text]),
            'icon' => null,
            'route' => $route,
            'type' => 'item',
            'children' => [],
        ];
    }

    /**
     * The shown entries of the menu, in order, within the user's parent categories:
     * an [OLD] one counts as the current one it is linked to, as in the filter.
     *
     * @param  array<string, mixed>  $item
     * @return Collection<int, array{product_category_id: int, name: string, is_enabled: bool}>
     */
    private function roots(array $item, User $user): Collection
    {
        $menu = ParentCategoryMenus::of($item);
        $allowedRootIds = $this->actorRoots->rootIdsFor($user, $menu['module']);

        return $this->settings->entries($menu['module'], $menu['area'])
            ->filter(fn (array $entry): bool => $entry['is_enabled'] && ($allowedRootIds === null
                || array_intersect($this->groups->currentRootIds([$entry['product_category_id']]), $allowedRootIds) !== []))
            ->values();
    }
}
