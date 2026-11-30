<?php

declare(strict_types=1);

namespace App\Services\Navigation;

use App\Enums\CategoryUsageArea;
use App\Models\ParentCategoryMenuEntry;
use App\Models\ProductCategory;
use App\Tables\Shared\ParentCategoryListModule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Which parent categories a list menu shows and in which order (spec 0440).
 * The candidates are the active parent categories of the module's area, [OLD]
 * ones included (user request 2026-11-30); the saved ones come first in their
 * order, with their switch, then any candidate never saved: the current ones,
 * shown, by name, then the [OLD] ones, hidden, by name. So the page opens on
 * the menus as they are, and a parent category created later shows up last.
 */
final class ParentCategoryMenuSettings
{
    /**
     * @return Collection<int, array{product_category_id: int, name: string, is_enabled: bool}>
     */
    public function entries(ParentCategoryListModule $module, ?CategoryUsageArea $area): Collection
    {
        // Step 1: the candidates and the saved choices of this menu
        $candidates = $this->candidates($area);
        $names = $candidates->map(static fn (ProductCategory $category): string => $category->name);
        $saved = ParentCategoryMenuEntry::query()
            ->where('module', $module->value)
            ->whereIn('product_category_id', $candidates->keys())
            ->orderBy('sort_order')
            ->get();

        // Step 2: saved first, in their order; then the rest: current shown, [OLD] hidden
        $savedIds = $saved->pluck('product_category_id')->all();
        $savedEntries = $saved->map(static fn (ParentCategoryMenuEntry $entry): array => [
            'product_category_id' => $entry->product_category_id,
            'name' => $names[$entry->product_category_id],
            'is_enabled' => $entry->is_enabled,
        ]);
        $newEntries = $candidates->except($savedIds)
            ->sortBy(static fn (ProductCategory $category): int => (int) $category->is_legacy)
            ->map(static fn (ProductCategory $category): array => [
                'product_category_id' => $category->id,
                'name' => $category->name,
                'is_enabled' => ! $category->is_legacy,
            ]);

        return $savedEntries->concat($newEntries->values())->values();
    }

    /**
     * The candidate ids of a menu, for validation.
     *
     * @return array<int, int>
     */
    public function candidateIds(?CategoryUsageArea $area): array
    {
        return $this->candidates($area)->keys()->all();
    }

    /**
     * Replaces the menu's choices: `$entries` in display order.
     *
     * @param  array<int, array{product_category_id: int, is_enabled: bool}>  $entries
     */
    public function save(ParentCategoryListModule $module, array $entries): void
    {
        DB::transaction(function () use ($module, $entries): void {
            ParentCategoryMenuEntry::query()->where('module', $module->value)->delete();

            foreach (array_values($entries) as $position => $entry) {
                ParentCategoryMenuEntry::query()->create([
                    'module' => $module->value,
                    'product_category_id' => (int) $entry['product_category_id'],
                    'sort_order' => $position,
                    'is_enabled' => (bool) $entry['is_enabled'],
                ]);
            }
        });
    }

    /**
     * Keyed by id, by name.
     *
     * @return Collection<int, ProductCategory>
     */
    private function candidates(?CategoryUsageArea $area): Collection
    {
        $query = ProductCategory::query()
            ->select(['id', 'name', 'is_legacy'])
            ->whereNull('parent_id')
            ->where('is_active', true);

        if ($area !== null) {
            $query->whereIn('usage_area', CategoryUsageArea::valuesVisibleIn($area));
        }

        return $query->orderBy('name')->orderBy('id')->get()->keyBy('id');
    }
}
