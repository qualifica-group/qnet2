<?php

declare(strict_types=1);

namespace App\Services\Quotes\Tree;

use App\Enums\QuoteLineType;
use App\Enums\TreeDimension;
use App\Models\Quote;
use App\Models\User;
use App\Policies\QuotePolicy;
use App\Services\Tree\TableTreeScope;
use App\Services\Tree\TreeCategoryKeys;
use App\Services\Tree\TreeKeyMaps;
use App\Services\Tree\TreeRecords;
use App\Services\Tree\TreeSource;
use App\Tables\QuotesTableDefinition;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The Offerte "Albero" (spec 0447, D-4): the offers of the list. Business
 * function and categories from the products of its REVENUE lines (the rule of
 * the list's category filter, RevenueCategoryQuoteIds); Stato = the system
 * status of its working status, Stato di lavorazione grouped by name; the
 * client is the opportunity's. Values: revenue, cost and margin (the last two
 * only with `quotes.viewCosts`, as the list) and the accepted offers.
 */
final class QuoteTreeSource implements TreeSource
{
    private const int CHUNK = 1000;

    /** Columns of the offer (or of its opportunity) that are a level as they are. */
    private const array OWN_COLUMNS = [
        TreeDimension::Registry->value => 'registry_id',
        TreeDimension::Company->value => 'company_id',
        TreeDimension::CompanySite->value => 'company_site_id',
        TreeDimension::OperationalSite->value => 'operational_site_id',
        TreeDimension::Supervisor->value => 'supervisor_id',
        TreeDimension::Commercial->value => 'commercial_id',
        TreeDimension::CommercialPartner->value => 'commercial_partner_id',
        TreeDimension::Reporter->value => 'reporter_id',
    ];

    public function __construct(
        private readonly QuotesTableDefinition $table,
        private readonly TreeCategoryKeys $categoryKeys,
    ) {}

    public function dimensions(): array
    {
        return [
            TreeDimension::BusinessFunction, TreeDimension::ParentCategory, TreeDimension::SubCategory,
            TreeDimension::Status, TreeDimension::WorkflowStatus,
            TreeDimension::Company, TreeDimension::CompanySite, TreeDimension::OperationalSite,
            TreeDimension::Supervisor, TreeDimension::Commercial, TreeDimension::CommercialPartner,
            TreeDimension::Reporter, TreeDimension::Registry,
        ];
    }

    public function canViewAny(User $actor): bool
    {
        return $actor->can('viewAny', Quote::class);
    }

    public function ids(?int $parentCategoryId, User $actor): QueryBuilder
    {
        return TableTreeScope::ids($this->table, 'quotes.id', $parentCategoryId);
    }

    public function keys(QueryBuilder $ids, array $dimensions): array
    {
        // Step 1: the offers with their own columns and their opportunity's client
        $rows = DB::table('quotes')
            ->join('opportunities', 'opportunities.id', '=', 'quotes.opportunity_id')
            ->whereIn('quotes.id', $ids)
            ->orderBy('quotes.id')
            ->get(['quotes.id', 'opportunities.registry_id', 'quotes.quote_workflow_status_id', ...array_map(
                static fn (string $column): string => 'quotes.'.$column,
                array_values(array_diff_key(self::OWN_COLUMNS, [TreeDimension::Registry->value => true])),
            )]);

        // Step 2: the keys of every requested dimension, and always the client
        $keys = [];
        $categories = null;
        $split = null;

        foreach (array_unique([...$dimensions, TreeDimension::Registry], SORT_REGULAR) as $dimension) {
            $keys[$dimension->value] = match ($dimension) {
                TreeDimension::Status => TreeKeyMaps::translate(TreeKeyMaps::own($rows, 'quote_workflow_status_id'), $this->systemStatusByWorkflowStatus()),
                TreeDimension::WorkflowStatus => TreeKeyMaps::translate(TreeKeyMaps::own($rows, 'quote_workflow_status_id'), TreeKeyMaps::canonicalByName('quote_workflow_statuses')),
                TreeDimension::BusinessFunction => $this->categoryKeys->businessFunctions($categories ??= $this->revenueCategories($ids)),
                TreeDimension::ParentCategory => ($split ??= $this->categoryKeys->parentAndSub($categories ??= $this->revenueCategories($ids)))['parent'],
                TreeDimension::SubCategory => ($split ??= $this->categoryKeys->parentAndSub($categories ??= $this->revenueCategories($ids)))['sub'],
                default => TreeKeyMaps::own($rows, self::OWN_COLUMNS[$dimension->value]),
            };
        }

        return ['ids' => $rows->map(static fn (object $row): int => (int) $row->id)->all(), 'keys' => $keys];
    }

    public function values(QueryBuilder $ids, User $actor): array
    {
        $seesCosts = $actor->can(QuotePolicy::VIEW_COSTS_PERMISSION);
        $values = ['revenue_cents' => [], 'cost_cents' => $seesCosts ? [] : null, 'margin_cents' => $seesCosts ? [] : null, 'accepted' => []];

        foreach (DB::table('quotes')->whereIn('id', $ids)->get(['id', 'revenue_net', 'cost_net', 'margin_net', 'accepted_at']) as $row) {
            $id = (int) $row->id;
            $values['revenue_cents'][$id] = TreeKeyMaps::cents($row->revenue_net);
            $values['accepted'][$id] = $row->accepted_at === null ? 0 : 1;

            if ($seesCosts) {
                $values['cost_cents'][$id] = TreeKeyMaps::cents($row->cost_net);
                $values['margin_cents'][$id] = TreeKeyMaps::cents($row->margin_net);
            }
        }

        return $values;
    }

    public function labelSources(): array
    {
        return [
            TreeDimension::Status->value => ['quote_system_statuses', 'name'],
            TreeDimension::WorkflowStatus->value => ['quote_workflow_statuses', 'name'],
        ];
    }

    public function recordDimensions(): array
    {
        return [TreeDimension::Status, TreeDimension::WorkflowStatus];
    }

    public function records(array $ids, array $keys, array $names, array $values): array
    {
        $registry = TreeDimension::Registry->value;
        $status = TreeDimension::Status->value;
        $workflow = TreeDimension::WorkflowStatus->value;
        $rows = [];

        foreach (array_chunk($ids, self::CHUNK) as $chunk) {
            foreach (DB::table('quotes')->whereIn('id', $chunk)->get(['id', 'code', 'title', 'quote_date', 'accepted_at']) as $quote) {
                $id = (int) $quote->id;
                $rows[] = [
                    'id' => $id,
                    'code' => $quote->code,
                    'title' => $quote->title,
                    'quote_date' => $quote->quote_date,
                    'client' => TreeRecords::joinedNames($keys[$registry][$id] ?? [], $names[$registry] ?? []),
                    'status' => TreeRecords::joinedNames($keys[$status][$id] ?? [], $names[$status] ?? []),
                    'workflow_status' => TreeRecords::joinedNames($keys[$workflow][$id] ?? [], $names[$workflow] ?? []),
                    'accepted_at' => $quote->accepted_at,
                    ...TreeRecords::valuesOf($id, $values),
                ];
            }
        }

        usort($rows, static fn (array $a, array $b): int => $b['id'] <=> $a['id']);

        return $rows;
    }

    /**
     * @return array<int, string> working status id => its system status id
     */
    private function systemStatusByWorkflowStatus(): array
    {
        return DB::table('quote_workflow_statuses')->whereNotNull('quote_system_status_id')->pluck('quote_system_status_id', 'id')
            ->map(static fn (mixed $id): string => (string) $id)
            ->all();
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function revenueCategories(QueryBuilder $ids): array
    {
        return TreeKeyMaps::pairs(
            DB::table('quote_lines')
                ->join('products', 'products.id', '=', 'quote_lines.product_id')
                ->where('quote_lines.line_type', QuoteLineType::Revenue->value)
                ->whereIn('quote_lines.quote_id', $ids),
            'quote_lines.quote_id',
            'products.category_id',
        );
    }
}
