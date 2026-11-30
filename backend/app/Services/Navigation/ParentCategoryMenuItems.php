<?php

declare(strict_types=1);

namespace App\Services\Navigation;

use App\Enums\CategoryUsageArea;
use App\Models\ProductCategory;
use App\Models\User;
use App\Tables\Shared\ActorParentCategories;
use App\Tables\Shared\ParentCategoryListModule;
use Illuminate\Support\Collection;

/**
 * The sub-entries of a list page's menu item, one per parent category (spec
 * 0439): the legacy "Commesse ISO", "Commesse SOA"... pages, generated from
 * the data instead of written by hand. A config item opts in with
 * `parent_category_menu` (`module`, optional `usage_area`). The entries are
 * the current (non-legacy), active parent categories the user works on in
 * that module (same limit as the "Categoria madre" filter, ActorParentCategories),
 * by name; each opens the list narrowed to that category. A leading "Tutte"
 * entry opens the whole list, as the legacy menus did.
 */
final class ParentCategoryMenuItems
{
    /** The config key of an item that gets these sub-entries. */
    public const string CONFIG_KEY = 'parent_category_menu';

    /** i18n label of the first entry, the whole list as before (the legacy "Tutte"). */
    public const string ALL_LABEL = 'navigation.allParentCategories';

    /** The list page's URL param naming the parent category (frontend `useParentCategoryPage`). */
    public const string ROUTE_PARAM = 'parent_category';

    public function __construct(private readonly ActorParentCategories $actorRoots) {}

    /**
     * @param  array<string, mixed>  $item  a config navigation item carrying CONFIG_KEY
     * @return array<int, array<string, mixed>>
     */
    public function for(array $item, User $user): array
    {
        // Step 1: the module and area the item lists
        $module = ParentCategoryListModule::from($item[self::CONFIG_KEY]['module']);
        $area = CategoryUsageArea::tryFrom((string) ($item[self::CONFIG_KEY]['usage_area'] ?? ''));

        // Step 2: the parent categories offered to this user
        $roots = $this->roots($user, $module, $area);

        if ($roots->isEmpty()) {
            return [];
        }

        // Step 3: "Tutte", then one entry each, opening the list narrowed to it
        $entries = $roots->map(fn (ProductCategory $root): array => $this->entry(
            "{$item['key']}.parent-category.{$root->id}",
            $root->name,
            $item['route'].'?'.http_build_query([self::ROUTE_PARAM => $root->id]),
            $root->name,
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
     * @return Collection<int, ProductCategory>
     */
    private function roots(User $user, ParentCategoryListModule $module, ?CategoryUsageArea $area): Collection
    {
        $query = ProductCategory::query()
            ->select(['id', 'name'])
            ->whereNull('parent_id')
            ->where('is_legacy', false)
            ->where('is_active', true);

        if ($area !== null) {
            $query->whereIn('usage_area', CategoryUsageArea::valuesVisibleIn($area));
        }

        $allowedRootIds = $this->actorRoots->rootIdsFor($user, $module);

        if ($allowedRootIds !== null) {
            $query->whereIn('id', $allowedRootIds);
        }

        return $query->orderBy('name')->orderBy('id')->get();
    }
}
