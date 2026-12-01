<?php

declare(strict_types=1);

namespace App\Services\Quotes;

use App\Models\Product;
use App\Models\ProductCategory;

/**
 * Spec 0437 D-1/D-2: how a creation from Offerte splits into one offer per
 * root product category ("categoria madre"). The one place that knows the
 * grouping, for the save (QuoteCreationPerRoot) and for the form's warning
 * before it (`form-context` `split_roots`, D-6).
 *
 * Roots come in order: first those of $opportunityCategoryIds (the new
 * opportunity's lines, D-2: each gets an offer even without rows), then those
 * of the offer rows' products by first appearance. A row whose product has no
 * category joins the first group; no root at all = one unbound group.
 */
final class QuoteRootGroups
{
    public function __construct(private readonly QuoteRootScope $rootScope) {}

    /**
     * @param  array<int, int|null>  $productIds  submitted offer-row index => its product id
     * @param  array<int, int>  $opportunityCategoryIds
     * @return array<int, array{root: int|null, rows: array<int, int>}> groups in order, `rows` = submitted indexes
     */
    public function plan(array $productIds, array $opportunityCategoryIds = []): array
    {
        $rootOfRow = $this->rootsOfRows($productIds);
        $roots = array_values(array_unique([
            ...array_keys($this->rootScope->groupByRoot($opportunityCategoryIds)),
            ...array_values(array_filter($rootOfRow, static fn (?int $root): bool => $root !== null)),
        ]));

        if ($roots === []) {
            return [['root' => null, 'rows' => array_keys($productIds)]];
        }

        $groups = array_map(static fn (int $root): array => ['root' => $root, 'rows' => []], $roots);
        $positionOf = array_flip($roots);

        foreach ($rootOfRow as $index => $rootId) {
            $groups[$rootId === null ? 0 : $positionOf[$rootId]]['rows'][] = $index;
        }

        return $groups;
    }

    /**
     * The roots plan() would create offers for (D-6 warning); [] when it
     * would create a single unbound offer.
     *
     * @param  array<int, int|null>  $productIds
     * @param  array<int, int>  $opportunityCategoryIds
     * @return array<int, int>
     */
    public function rootIds(array $productIds, array $opportunityCategoryIds = []): array
    {
        return array_values(array_filter(array_column($this->plan($productIds, $opportunityCategoryIds), 'root')));
    }

    /**
     * rootIds() with their names, in the same order: the `split_roots` the
     * create form warns with (D-6).
     *
     * @param  array<int, int|null>  $productIds
     * @param  array<int, int>  $opportunityCategoryIds
     * @return array<int, array{id: int, name: string}>
     */
    public function namedRootIds(array $productIds, array $opportunityCategoryIds = []): array
    {
        $rootIds = $this->rootIds($productIds, $opportunityCategoryIds);
        $names = ProductCategory::query()->whereKey($rootIds)->pluck('name', 'id');

        return array_map(static fn (int $id): array => ['id' => $id, 'name' => (string) $names->get($id)], $rootIds);
    }

    /**
     * @param  array<int, int|null>  $productIds
     * @return array<int, int|null> submitted index => root of its product's category
     */
    private function rootsOfRows(array $productIds): array
    {
        $categoryOf = Product::query()
            ->whereIn('id', array_values(array_filter(array_unique($productIds))))
            ->pluck('category_id', 'id');

        return array_map(function (?int $productId) use ($categoryOf): ?int {
            $categoryId = $productId === null ? null : $categoryOf->get($productId);

            return $categoryId === null ? null : $this->rootScope->rootIdOf((int) $categoryId);
        }, $productIds);
    }
}
