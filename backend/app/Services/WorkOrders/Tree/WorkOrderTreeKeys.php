<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\Tree;

use App\Enums\TreeDimension;
use App\Services\Tree\TreeCategoryKeys;
use App\Services\Tree\TreeKeyMaps;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The group keys of each commessa per Albero dimension (spec 0445, D-4/D-5/D-6),
 * a fixed number of queries whatever the number of commesse. Client, company,
 * sites and business function are the commessa's own when born without an offer
 * (spec 0431), else those of its offers: its `quote_id` and the offers of its
 * pivot lines (a multi-offer commessa may have several); Commerciale, Partner
 * commerciale and Segnalatore are the offer's. The business function is derived
 * from the "funzione aziendale + categoria" rows at read time (spec 0446); the
 * category levels from the products of its revenue lines and its own rows.
 */
final class WorkOrderTreeKeys
{
    public function __construct(private readonly TreeCategoryKeys $categoryKeys) {}

    /**
     * @param  QueryBuilder  $ids  select of the commesse ids
     * @param  array<int, TreeDimension>  $dimensions
     * @return array{ids: array<int, int>, keys: array<string, array<int, array<int, string>>>}
     */
    public function load(QueryBuilder $ids, array $dimensions): array
    {
        // Step 1: the commesse with their own columns
        $rows = DB::table('work_orders')
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get(['id', 'work_phase', 'work_order_workflow_status_id', 'is_standalone', 'registry_id', 'company_id', 'company_site_id', 'operational_site_id']);
        $standalone = $rows->where('is_standalone', true);

        // Step 2: the keys of every requested dimension, and always the client (the "Clienti" count, D-10)
        $keys = [];
        $categories = null;

        foreach (array_unique([...$dimensions, TreeDimension::Registry], SORT_REGULAR) as $dimension) {
            $keys[$dimension->value] = match ($dimension) {
                TreeDimension::WorkPhase => TreeKeyMaps::own($rows, 'work_phase'),
                TreeDimension::WorkflowStatus => TreeKeyMaps::translate(TreeKeyMaps::own($rows, 'work_order_workflow_status_id'), TreeKeyMaps::canonicalByName('work_order_workflow_statuses')),
                TreeDimension::Supervisor => TreeKeyMaps::pairs(DB::table('work_order_supervisor')->whereIn('work_order_id', $ids), 'work_order_id', 'user_id'),
                TreeDimension::Company => TreeKeyMaps::merge(TreeKeyMaps::own($standalone, 'company_id'), $this->offerKeys($ids, 'quotes.company_id')),
                TreeDimension::CompanySite => TreeKeyMaps::merge(TreeKeyMaps::own($standalone, 'company_site_id'), $this->offerKeys($ids, 'quotes.company_site_id')),
                TreeDimension::OperationalSite => TreeKeyMaps::merge(TreeKeyMaps::own($standalone, 'operational_site_id'), $this->offerKeys($ids, 'quotes.operational_site_id')),
                // The offer's own referents (a commessa born without an offer has none).
                TreeDimension::Commercial => $this->offerKeys($ids, 'quotes.commercial_id'),
                TreeDimension::CommercialPartner => $this->offerKeys($ids, 'quotes.commercial_partner_id'),
                TreeDimension::Reporter => $this->offerKeys($ids, 'quotes.reporter_id'),
                TreeDimension::ParentCategory => ($categories ??= $this->categoryKeys->parentAndSub($this->revenueCategories($ids)))['parent'],
                TreeDimension::SubCategory => ($categories ??= $this->categoryKeys->parentAndSub($this->revenueCategories($ids)))['sub'],
                TreeDimension::Registry => TreeKeyMaps::merge(TreeKeyMaps::own($standalone, 'registry_id'), $this->offerKeys($ids, 'opportunities.registry_id')),
                TreeDimension::BusinessFunction => $this->categoryKeys->businessFunctions($this->productLineCategories($ids)),
                TreeDimension::Status => [],
            };
        }

        return ['ids' => $rows->map(static fn (object $row): int => (int) $row->id)->all(), 'keys' => $keys];
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function offerKeys(QueryBuilder $ids, string $column): array
    {
        return TreeKeyMaps::merge(...array_map(
            static fn (array $offer): array => TreeKeyMaps::pairs($offer[0], $offer[1], $column),
            $this->offerQueries($ids),
        ));
    }

    /**
     * The categories of the "funzione aziendale + categoria" rows: the offer's
     * opportunity's, the commessa's own when born without one.
     *
     * @return array<int, array<int, string>>
     */
    private function productLineCategories(QueryBuilder $ids): array
    {
        $own = TreeKeyMaps::pairs(DB::table('work_order_product_lines')->whereIn('work_order_id', $ids), 'work_order_id', 'product_category_id');
        $offers = array_map(
            static fn (array $offer): array => TreeKeyMaps::pairs(
                $offer[0]->join('opportunity_product_lines', 'opportunity_product_lines.opportunity_id', '=', 'opportunities.id'),
                $offer[1],
                'opportunity_product_lines.product_category_id',
            ),
            $this->offerQueries($ids),
        );

        return TreeKeyMaps::merge($own, ...$offers);
    }

    /**
     * The categories of the commessa's REVENUE lines (the products of its offer
     * lines) or, born without an offer, of its own rows and products (spec 0431).
     *
     * @return array<int, array<int, string>>
     */
    private function revenueCategories(QueryBuilder $ids): array
    {
        return TreeKeyMaps::merge(
            TreeKeyMaps::pairs(
                DB::table('quote_line_work_order')
                    ->join('quote_lines', 'quote_lines.id', '=', 'quote_line_work_order.quote_line_id')
                    ->join('products', 'products.id', '=', 'quote_lines.product_id')
                    ->whereIn('quote_line_work_order.work_order_id', $ids),
                'quote_line_work_order.work_order_id',
                'products.category_id',
            ),
            TreeKeyMaps::pairs(DB::table('work_order_product_lines')->whereIn('work_order_id', $ids), 'work_order_id', 'product_category_id'),
            TreeKeyMaps::pairs(
                DB::table('work_order_products')
                    ->join('products', 'products.id', '=', 'work_order_products.product_id')
                    ->whereIn('work_order_products.work_order_id', $ids),
                'work_order_products.work_order_id',
                'products.category_id',
            ),
        );
    }

    /**
     * Commessa -> offer rows joined up to the opportunity: the commessa's own offer and its lines' offers,
     * each with its commessa id column.
     *
     * @return array<int, array{0: QueryBuilder, 1: string}>
     */
    private function offerQueries(QueryBuilder $ids): array
    {
        $own = DB::table('work_orders')
            ->join('quotes', 'quotes.id', '=', 'work_orders.quote_id')
            ->join('opportunities', 'opportunities.id', '=', 'quotes.opportunity_id')
            ->whereIn('work_orders.id', $ids)
            ->where('work_orders.is_standalone', false);
        $lines = DB::table('quote_line_work_order')
            ->join('quote_lines', 'quote_lines.id', '=', 'quote_line_work_order.quote_line_id')
            ->join('quotes', 'quotes.id', '=', 'quote_lines.quote_id')
            ->join('opportunities', 'opportunities.id', '=', 'quotes.opportunity_id')
            ->whereIn('quote_line_work_order.work_order_id', $ids);

        return [[$own, 'work_orders.id'], [$lines, 'quote_line_work_order.work_order_id']];
    }
}
