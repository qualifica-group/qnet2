<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\Tree;

use App\Enums\WorkOrderTreeDimension;
use App\Services\ProductCategories\CategoryHierarchy;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The group keys of each commessa per Albero dimension (spec 0445, D-4/D-5/D-6),
 * a fixed number of queries whatever the number of commesse. Client, company,
 * sites and business function are the commessa's own when born without an offer
 * (spec 0431), else those of its offers: its `quote_id` and the offers of its
 * pivot lines (a multi-offer commessa may have several); Commerciale, Partner
 * commerciale and Segnalatore are the offer's. The business function
 * is derived from the rows' categories at read time, never the stored one. The workflow status
 * is keyed by the lowest id among the statuses of the same name, so omonymous
 * statuses of different workflows fall in one group.
 */
final class WorkOrderTreeKeys
{
    public function __construct(
        private readonly CategoryHierarchy $hierarchy,
        private readonly WorkOrderTreeCategoryKeys $categoryKeys,
    ) {}

    /**
     * @param  QueryBuilder  $ids  select of the commesse ids
     * @param  array<int, WorkOrderTreeDimension>  $dimensions
     * @return array{ids: array<int, int>, keys: array<string, array<int, array<int, string>>>}
     */
    public function load(QueryBuilder $ids, array $dimensions): array
    {
        // Step 1: the commesse with their own columns
        $rows = DB::table('work_orders')
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get(['id', 'work_phase', 'work_order_workflow_status_id', 'is_standalone', 'registry_id', 'company_id', 'company_site_id', 'operational_site_id']);

        // Step 2: the keys of every requested dimension, and always the client (the "Clienti" count, D-10)
        $wanted = array_unique([...array_map(static fn (WorkOrderTreeDimension $dimension): string => $dimension->value, $dimensions), WorkOrderTreeDimension::Registry->value]);
        $keys = [];
        $categories = null;

        foreach ($wanted as $dimension) {
            $keys[$dimension] = match (WorkOrderTreeDimension::from($dimension)) {
                WorkOrderTreeDimension::WorkPhase => $this->ownKeys($rows, 'work_phase'),
                WorkOrderTreeDimension::WorkflowStatus => $this->workflowStatusKeys($rows),
                WorkOrderTreeDimension::Supervisor => $this->pairs(DB::table('work_order_supervisor')->whereIn('work_order_id', $ids), 'work_order_id', 'user_id'),
                WorkOrderTreeDimension::Company => $this->merge($this->ownKeys($rows->where('is_standalone', true), 'company_id'), $this->offerKeys($ids, 'quotes.company_id')),
                WorkOrderTreeDimension::CompanySite => $this->merge($this->ownKeys($rows->where('is_standalone', true), 'company_site_id'), $this->offerKeys($ids, 'quotes.company_site_id')),
                WorkOrderTreeDimension::OperationalSite => $this->merge($this->ownKeys($rows->where('is_standalone', true), 'operational_site_id'), $this->offerKeys($ids, 'quotes.operational_site_id')),
                // The offer's own referents (a commessa born without an offer has none).
                WorkOrderTreeDimension::Commercial => $this->offerKeys($ids, 'quotes.commercial_id'),
                WorkOrderTreeDimension::CommercialPartner => $this->offerKeys($ids, 'quotes.commercial_partner_id'),
                WorkOrderTreeDimension::Reporter => $this->offerKeys($ids, 'quotes.reporter_id'),
                WorkOrderTreeDimension::ParentCategory => ($categories ??= $this->categoryKeys->load($ids))['parent'],
                WorkOrderTreeDimension::SubCategory => ($categories ??= $this->categoryKeys->load($ids))['sub'],
                WorkOrderTreeDimension::Registry => $this->merge($this->ownKeys($rows->where('is_standalone', true), 'registry_id'), $this->offerKeys($ids, 'opportunities.registry_id')),
                WorkOrderTreeDimension::BusinessFunction => $this->businessFunctionKeys($ids),
            };
        }

        return ['ids' => $rows->map(static fn (object $row): int => (int) $row->id)->all(), 'keys' => $keys];
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return array<int, array<int, string>>
     */
    private function ownKeys(Collection $rows, string $column): array
    {
        $keys = [];

        foreach ($rows as $row) {
            if ($row->{$column} !== null) {
                $keys[(int) $row->id] = [(string) $row->{$column}];
            }
        }

        return $keys;
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return array<int, array<int, string>>
     */
    private function workflowStatusKeys(Collection $rows): array
    {
        $statuses = DB::table('work_order_workflow_statuses')->orderBy('id')->get(['id', 'name']);
        $canonical = [];

        foreach ($statuses as $status) {
            $canonical[(string) $status->name] ??= (string) $status->id;
        }

        $byId = $statuses->mapWithKeys(static fn (object $status): array => [(int) $status->id => $canonical[(string) $status->name]])->all();
        $keys = [];

        foreach ($rows as $row) {
            $key = $byId[(int) $row->work_order_workflow_status_id] ?? null;

            if ($key !== null) {
                $keys[(int) $row->id] = [$key];
            }
        }

        return $keys;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function offerKeys(QueryBuilder $ids, string $column): array
    {
        return $this->merge(...array_map(
            fn (array $offer): array => $this->pairs($offer[0], $offer[1], $column),
            $this->offerQueries($ids),
        ));
    }

    /**
     * The business functions of each commessa, computed ON THE FLY from the
     * categories of its "funzione aziendale + categoria" rows (the offer's
     * opportunity's, the commessa's own when born without one): the effective
     * business function of each category today (CategoryHierarchy), never the
     * value stored on the row when it was written, which goes stale once a
     * category moves or changes function (user decision 2026-12-01).
     *
     * @return array<int, array<int, string>>
     */
    private function businessFunctionKeys(QueryBuilder $ids): array
    {
        $own = $this->pairs(DB::table('work_order_product_lines')->whereIn('work_order_id', $ids), 'work_order_id', 'product_category_id');
        $offers = array_map(
            fn (array $offer): array => $this->pairs(
                $offer[0]->join('opportunity_product_lines', 'opportunity_product_lines.opportunity_id', '=', 'opportunities.id'),
                $offer[1],
                'opportunity_product_lines.product_category_id',
            ),
            $this->offerQueries($ids),
        );
        $functionByCategory = $this->hierarchy->effectiveBusinessFunctionSummaries();
        $keys = [];

        foreach ($this->merge($own, ...$offers) as $workOrderId => $categoryIds) {
            $functions = array_filter(array_map(
                static fn (string $categoryId): ?string => isset($functionByCategory[(int) $categoryId]) ? (string) $functionByCategory[(int) $categoryId]['id'] : null,
                $categoryIds,
            ));

            if ($functions !== []) {
                $keys[$workOrderId] = array_values(array_unique($functions));
            }
        }

        return $keys;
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

    /**
     * Distinct (commessa, value) pairs grouped by commessa; null values are dropped.
     *
     * @return array<int, array<int, string>>
     */
    private function pairs(QueryBuilder $query, string $workOrderColumn, string $valueColumn): array
    {
        $rows = $query->whereNotNull($valueColumn)
            ->distinct()
            ->select([$workOrderColumn.' as work_order_id', $valueColumn.' as group_key'])
            ->get();
        $keys = [];

        foreach ($rows as $row) {
            $keys[(int) $row->work_order_id][] = (string) $row->group_key;
        }

        return $keys;
    }

    /**
     * @param  array<int, array<int, string>>  ...$maps
     * @return array<int, array<int, string>>
     */
    private function merge(array ...$maps): array
    {
        $merged = [];

        foreach ($maps as $map) {
            foreach ($map as $workOrderId => $keys) {
                $merged[$workOrderId] = array_values(array_unique([...($merged[$workOrderId] ?? []), ...$keys]));
            }
        }

        return $merged;
    }
}
