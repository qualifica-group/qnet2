<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\Tree;

use App\Services\ProductCategories\CategoryHierarchy;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The "Categoria madre" and "Sottocategoria" keys of each commessa for the
 * Albero (spec 0445, user request 2026-12-01), from the categories of its own
 * REVENUE lines (the products of its offer lines), or, for a commessa born
 * without an offer, of its own category rows and products (spec 0431).
 *
 * Categoria madre = the root of the category; Sottocategoria = the category
 * itself (none when the product sits on the root). A legacy category linked to
 * a current one (`current_category_id`, e.g. [OLD] FORMAZIONE -> Formazione)
 * counts as the current one, as on the parent category menu pages.
 */
final class WorkOrderTreeCategoryKeys
{
    public function __construct(private readonly CategoryHierarchy $hierarchy) {}

    /**
     * @param  QueryBuilder  $ids  select of the commesse ids
     * @return array{parent: array<int, array<int, string>>, sub: array<int, array<int, string>>}
     */
    public function load(QueryBuilder $ids): array
    {
        // Step 1: the (commessa, category) pairs of its revenue lines and own rows
        $pairs = $this->pairs($ids);

        // Step 2: each category's root, both folded onto their current category
        $parentIdMap = $this->hierarchy->parentIdMap();
        $current = DB::table('product_categories')->whereNotNull('current_category_id')->pluck('current_category_id', 'id')
            ->map(static fn (mixed $id): int => (int) $id)->all();
        $fold = static fn (int $categoryId): int => $current[$categoryId] ?? $categoryId;

        // Step 3: the keys
        $parent = [];
        $sub = [];

        foreach ($pairs as $workOrderId => $categoryIds) {
            foreach ($categoryIds as $categoryId) {
                $rootId = $this->rootOf($categoryId, $parentIdMap);

                if ($rootId === null) {
                    continue;
                }

                $parent[$workOrderId][(string) $fold($rootId)] = true;

                if ($categoryId !== $rootId) {
                    $sub[$workOrderId][(string) $fold($categoryId)] = true;
                }
            }
        }

        $asKeys = static fn (array $set): array => array_map('strval', array_keys($set));

        return ['parent' => array_map($asKeys, $parent), 'sub' => array_map($asKeys, $sub)];
    }

    /**
     * @return array<int, array<int, int>> category ids by commessa
     */
    private function pairs(QueryBuilder $ids): array
    {
        $queries = [
            DB::table('quote_line_work_order')
                ->join('quote_lines', 'quote_lines.id', '=', 'quote_line_work_order.quote_line_id')
                ->join('products', 'products.id', '=', 'quote_lines.product_id')
                ->whereIn('quote_line_work_order.work_order_id', $ids)
                ->whereNotNull('products.category_id')
                ->select('quote_line_work_order.work_order_id as work_order_id', 'products.category_id as category_id'),
            DB::table('work_order_product_lines')
                ->whereIn('work_order_id', $ids)
                ->select('work_order_id', 'product_category_id as category_id'),
            DB::table('work_order_products')
                ->join('products', 'products.id', '=', 'work_order_products.product_id')
                ->whereIn('work_order_products.work_order_id', $ids)
                ->whereNotNull('products.category_id')
                ->select('work_order_products.work_order_id as work_order_id', 'products.category_id as category_id'),
        ];
        $pairs = [];

        foreach ($queries as $query) {
            foreach ($query->distinct()->get() as $row) {
                $pairs[(int) $row->work_order_id][(int) $row->category_id] = (int) $row->category_id;
            }
        }

        return array_map('array_values', $pairs);
    }

    /**
     * @param  array<int, int|null>  $parentIdMap
     */
    private function rootOf(int $categoryId, array $parentIdMap): ?int
    {
        $seen = [];

        while (array_key_exists($categoryId, $parentIdMap) && ! isset($seen[$categoryId])) {
            $seen[$categoryId] = true;
            $parentId = $parentIdMap[$categoryId];

            if ($parentId === null) {
                return $categoryId;
            }

            $categoryId = $parentId;
        }

        return null;
    }
}
