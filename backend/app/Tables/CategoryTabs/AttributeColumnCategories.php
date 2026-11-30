<?php

declare(strict_types=1);

namespace App\Tables\CategoryTabs;

use App\Models\ProductCategory;
use App\Products\ProductCategoryBranches;
use App\Tables\Shared\LinkedCategoryGroups;
use App\Tables\Shared\ParentCategoryListModule;
use App\Tables\Shared\PresetListFilters;
use Illuminate\Support\Facades\Auth;

/**
 * The categories whose flexible fields a grid shows as `attr.<code>` columns,
 * deduced from the advanced filter values (spec 0374, D-1, D-9, D-10).
 *
 * The selection is `product_category`, else the effective roots of
 * `parent_category` (PresetListFilters::effectiveRootIds(): an empty value is
 * every root of an actor limited in that module, user directives 2026-11-12
 * and 2026-11-16). In the parent
 * category a root stands for its whole group (D-12). In the product category one
 * category is taken as is; several only when they all belong to the same linked group: a
 * current root plus the legacy roots pointing at it (`current_category_id`),
 * every one still a root. Anything else shows no column.
 *
 * `$wholeBranch` (the Commesse grid, user request 2026-11-30): a parent
 * category shows the fields of every category of its group's branches too,
 * since many fields live only on a sub-category; the sub-category filter
 * narrows them, several picks showing the fields of each.
 */
final class AttributeColumnCategories
{
    public function __construct(
        private readonly LinkedCategoryGroups $groups,
        private readonly PresetListFilters $presets,
        private readonly ProductCategoryBranches $branches,
    ) {}

    /**
     * @param  array<string, mixed>  $values  advanced filter values by name
     * @param  ParentCategoryListModule|null  $module  the module of the grid's parent category filter, null when it has none
     * @param  bool  $wholeBranch  a parent category stands for its whole branch, several sub-categories for each of them
     * @return array<int, int> the current category first, then the legacy ones by id; [] = no column
     */
    public function fromFilters(array $values, ?ParentCategoryListModule $module, bool $wholeBranch = false): array
    {
        $products = array_values(array_unique(PresetListFilters::ids($values[PresetListFilters::PRODUCT_CATEGORY] ?? null)));
        sort($products);

        if ($products !== []) {
            return count($products) === 1 || $wholeBranch ? $products : $this->linkedGroup($products);
        }

        // A request without the parent category (a grid inside a record) shows no column.
        if ($module === null || ! array_key_exists(PresetListFilters::PARENT_CATEGORY, $values)) {
            return [];
        }

        $roots = $this->presets->effectiveRootIds($values[PresetListFilters::PARENT_CATEGORY], Auth::user(), $module);
        $group = $roots === null ? [] : $this->parentGroup($roots);

        return $wholeBranch ? $this->withDescendants($group) : $group;
    }

    /**
     * The roots of $group, then every category under each of them.
     *
     * @param  array<int, int>  $group
     * @return array<int, int>
     */
    private function withDescendants(array $group): array
    {
        $descendants = [];

        foreach ($group as $rootId) {
            array_push($descendants, ...array_slice($this->branches->branchIds($rootId), 1));
        }

        return array_values(array_unique([...$group, ...$descendants]));
    }

    /**
     * Parent category (spec 0374 D-12): a root stands for its whole group, a
     * linked legacy root for its current one; two different roots show nothing.
     *
     * @param  array<int, int>  $selection
     * @return array<int, int>
     */
    private function parentGroup(array $selection): array
    {
        $roots = $this->groups->currentRootIds($selection);

        return count($roots) === 1 ? $this->groups->withLinkedLegacy($roots) : [];
    }

    /**
     * @param  array<int, int>  $selection  sorted ids, two or more
     * @return array<int, int>
     */
    private function linkedGroup(array $selection): array
    {
        $roots = ProductCategory::query()
            ->whereIn('id', $selection)
            ->whereNull('parent_id')
            ->get(['id', 'is_legacy', 'current_category_id']);

        if ($roots->count() !== count($selection)) {
            return [];
        }

        $groups = $roots->map(static fn (ProductCategory $root): ?int => $root->is_legacy ? $root->current_category_id : $root->id);
        $current = $groups->first();

        if ($current === null || $groups->unique()->count() !== 1 || ! $this->isCurrentRoot($current)) {
            return [];
        }

        return [...array_filter([$current], static fn (int $id): bool => in_array($id, $selection, true)), ...array_values(array_diff($selection, [$current]))];
    }

    private function isCurrentRoot(int $id): bool
    {
        return ProductCategory::query()->whereKey($id)->whereNull('parent_id')->where('is_legacy', false)->exists();
    }
}
