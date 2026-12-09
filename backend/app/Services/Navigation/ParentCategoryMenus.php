<?php

declare(strict_types=1);

namespace App\Services\Navigation;

use App\Enums\CategoryUsageArea;
use App\Tables\Shared\ParentCategoryListModule;

/**
 * The menu items that list their parent categories (spec 0439/0440): every
 * navigation config item carrying `parent_category_menu`, found in the tree,
 * so a new list opts in from the config alone. Items sharing a module
 * (Commesse di Progetto on the Commesse categories) share one settings entry,
 * the first item's.
 */
final class ParentCategoryMenus
{
    /**
     * @return array<int, array{module: ParentCategoryListModule, label: string, area: CategoryUsageArea|null}>
     */
    public function all(): array
    {
        $menus = [];

        foreach ($this->collect(config('navigation.items', [])) as $menu) {
            $menus[$menu['module']->value] ??= $menu;
        }

        return array_values($menus);
    }

    /**
     * @return array{module: ParentCategoryListModule, label: string, area: CategoryUsageArea|null}|null
     */
    public function find(ParentCategoryListModule $module): ?array
    {
        foreach ($this->all() as $menu) {
            if ($menu['module'] === $module) {
                return $menu;
            }
        }

        return null;
    }

    /**
     * The module and area an item lists.
     *
     * @param  array<string, mixed>  $item
     * @return array{module: ParentCategoryListModule, label: string, area: CategoryUsageArea|null}
     */
    public static function of(array $item): array
    {
        $settings = $item[ParentCategoryMenuItems::CONFIG_KEY];

        return [
            'module' => ParentCategoryListModule::from($settings['module']),
            'label' => $item['label'],
            'area' => CategoryUsageArea::tryFrom((string) ($settings['usage_area'] ?? '')),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array{module: ParentCategoryListModule, label: string, area: CategoryUsageArea|null}>
     */
    private function collect(array $items): array
    {
        $menus = [];

        foreach ($items as $item) {
            if (isset($item[ParentCategoryMenuItems::CONFIG_KEY])) {
                $menus[] = self::of($item);
            }

            $menus = [...$menus, ...$this->collect($item['children'] ?? [])];
        }

        return $menus;
    }
}
