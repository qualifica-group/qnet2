<?php

declare(strict_types=1);

namespace App\Tables\CategoryTabs;

use Closure;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The (work order, source offer) pairs behind the Commesse category filters and
 * visibility scope (spec 0335 rev.3, D-9): a commessa's own `quote_id` (mono-offer)
 * plus the offers of its lines in `quote_line_work_order`, the only source of a
 * multi-offer one (spec 0267, D-4). Same set as `WorkOrder::sourceQuoteIds()`, as SQL.
 */
final class WorkOrderSourceQuotes
{
    /**
     * Columns `work_order_id`, `quote_id`; UNION drops the duplicate pairs.
     */
    public static function query(): QueryBuilder
    {
        $lineQuotes = DB::table('quote_line_work_order')
            ->join('quote_lines', 'quote_lines.id', '=', 'quote_line_work_order.quote_line_id')
            ->select('quote_line_work_order.work_order_id', 'quote_lines.quote_id');

        return DB::table('work_orders')
            ->whereNotNull('work_orders.quote_id')
            ->select('work_orders.id as work_order_id', 'work_orders.quote_id')
            ->union($lineQuotes);
    }

    /**
     * A `whereIn` subquery callback selecting the work orders with a source
     * offer carrying a REVENUE line in the given category (or branch), plus
     * those born without an offer whose own business-function lines are in it
     * (spec 0431, D-10/D-11: their categories stand for the revenue lines).
     *
     * The UNION sits in a derived table: as a bare `IN (... UNION ...)` MySQL
     * runs it as a dependent subquery, rebuilding the source pairs once per
     * outer work order (over 180 s for an operator with a competence tier,
     * 2026-12-09 production). A derived table is materialized once.
     *
     * @param  int|array<int, int>  $categoryIds
     * @return Closure(QueryBuilder): QueryBuilder
     */
    public static function withRevenueCategory(int|array $categoryIds): Closure
    {
        $competent = DB::query()
            ->select('source_quotes.work_order_id')
            ->fromSub(self::query(), 'source_quotes')
            ->whereIn('source_quotes.quote_id', RevenueCategoryQuoteIds::subquery($categoryIds))
            ->union(
                DB::table('work_order_product_lines')
                    ->select('work_order_product_lines.work_order_id')
                    ->whereIn('work_order_product_lines.product_category_id', (array) $categoryIds)
            )
            ->union(
                DB::table('work_order_products')
                    ->join('products', 'products.id', '=', 'work_order_products.product_id')
                    ->select('work_order_products.work_order_id')
                    ->whereIn('products.category_id', (array) $categoryIds)
            );

        return static fn (QueryBuilder $ids): QueryBuilder => $ids
            ->select('competent_work_orders.work_order_id')
            ->fromSub($competent, 'competent_work_orders');
    }
}
