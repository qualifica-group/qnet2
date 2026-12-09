<?php

declare(strict_types=1);

namespace App\Services\Opportunities\Tree;

use App\Enums\TreeDimension;
use App\Enums\WorkflowStatusSystemKey;
use App\Models\Opportunity;
use App\Models\User;
use App\Services\Tree\TableTreeScope;
use App\Services\Tree\TreeCategoryKeys;
use App\Services\Tree\TreeKeyMaps;
use App\Services\Tree\TreeRecords;
use App\Services\Tree\TreeSource;
use App\Tables\OpportunitiesTableDefinition;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The Opportunita' "Albero" (spec 0447, D-3): the opportunities of the list.
 * Business function and categories from its "funzione aziendale + categoria"
 * rows (function on the fly, spec 0446); Stato = the system statuses of its
 * offers, `open` without offers (as the list, OpportunitySystemStatusColumn).
 * Values: estimated value, weighted value (value x probability) and offers.
 */
final class OpportunityTreeSource implements TreeSource
{
    private const int CHUNK = 1000;

    /** Columns of the opportunity that are a level as they are. */
    private const array OWN_COLUMNS = [
        TreeDimension::Registry->value => 'registry_id',
        TreeDimension::OperationalSite->value => 'operational_site_id',
        TreeDimension::Supervisor->value => 'supervisor_id',
        TreeDimension::Commercial->value => 'commercial_id',
        TreeDimension::CommercialPartner->value => 'commercial_partner_id',
        TreeDimension::Reporter->value => 'reporter_id',
    ];

    public function __construct(
        private readonly OpportunitiesTableDefinition $table,
        private readonly TreeCategoryKeys $categoryKeys,
    ) {}

    public function dimensions(): array
    {
        return [
            TreeDimension::BusinessFunction, TreeDimension::ParentCategory, TreeDimension::SubCategory, TreeDimension::Status,
            TreeDimension::OperationalSite, TreeDimension::Supervisor, TreeDimension::Commercial,
            TreeDimension::CommercialPartner, TreeDimension::Reporter, TreeDimension::Registry,
        ];
    }

    public function canViewAny(User $actor): bool
    {
        return $actor->can('viewAny', Opportunity::class);
    }

    public function ids(?int $parentCategoryId, User $actor): QueryBuilder
    {
        return TableTreeScope::ids($this->table, 'opportunities.id', $parentCategoryId);
    }

    public function keys(QueryBuilder $ids, array $dimensions): array
    {
        // Step 1: the opportunities with their own columns
        $rows = DB::table('opportunities')->whereIn('id', $ids)->orderBy('id')->get(['id', ...array_values(self::OWN_COLUMNS)]);

        // Step 2: the keys of every requested dimension, and always the client
        $keys = [];
        $categories = null;
        $split = null;

        foreach (array_unique([...$dimensions, TreeDimension::Registry], SORT_REGULAR) as $dimension) {
            $keys[$dimension->value] = match ($dimension) {
                TreeDimension::Status => $this->statusKeys($ids, $rows->pluck('id')->all()),
                TreeDimension::BusinessFunction => $this->categoryKeys->businessFunctions($categories ??= $this->lineCategories($ids)),
                TreeDimension::ParentCategory => ($split ??= $this->categoryKeys->parentAndSub($categories ??= $this->lineCategories($ids)))['parent'],
                TreeDimension::SubCategory => ($split ??= $this->categoryKeys->parentAndSub($categories ??= $this->lineCategories($ids)))['sub'],
                default => TreeKeyMaps::own($rows, self::OWN_COLUMNS[$dimension->value]),
            };
        }

        return ['ids' => $rows->map(static fn (object $row): int => (int) $row->id)->all(), 'keys' => $keys];
    }

    public function values(QueryBuilder $ids, User $actor): array
    {
        $estimated = [];
        $weighted = [];

        foreach (DB::table('opportunities')->whereIn('id', $ids)->whereNotNull('estimated_value')->get(['id', 'estimated_value', 'success_probability']) as $row) {
            $cents = TreeKeyMaps::cents($row->estimated_value);
            $estimated[(int) $row->id] = $cents;
            $weighted[(int) $row->id] = (int) round($cents * (int) $row->success_probability / 100);
        }

        $quotes = DB::table('quotes')->whereIn('opportunity_id', $ids)->groupBy('opportunity_id')
            ->selectRaw('opportunity_id, COUNT(*) as total')
            ->pluck('total', 'opportunity_id')
            ->map(static fn (mixed $total): int => (int) $total)
            ->all();

        return ['estimated_cents' => $estimated, 'weighted_cents' => $weighted, 'quotes' => $quotes];
    }

    public function labelSources(): array
    {
        return [TreeDimension::Status->value => ['quote_system_statuses', 'name']];
    }

    public function recordDimensions(): array
    {
        return [TreeDimension::Status];
    }

    public function records(array $ids, array $keys, array $names, array $values): array
    {
        $registry = TreeDimension::Registry->value;
        $status = TreeDimension::Status->value;
        $rows = [];

        foreach (array_chunk($ids, self::CHUNK) as $chunk) {
            foreach (DB::table('opportunities')->whereIn('id', $chunk)->get(['id', 'name', 'success_probability']) as $opportunity) {
                $id = (int) $opportunity->id;
                $rows[] = [
                    'id' => $id,
                    'name' => $opportunity->name,
                    'client' => TreeRecords::joinedNames($keys[$registry][$id] ?? [], $names[$registry] ?? []),
                    'status' => TreeRecords::joinedNames($keys[$status][$id] ?? [], $names[$status] ?? []),
                    'success_probability' => $opportunity->success_probability === null ? null : (int) $opportunity->success_probability,
                    ...TreeRecords::valuesOf($id, $values),
                ];
            }
        }

        usort($rows, static fn (array $a, array $b): int => $b['id'] <=> $a['id']);

        return $rows;
    }

    /**
     * The system statuses of each opportunity's offers; one without offers sits on `open`.
     *
     * @param  array<int, int|string>  $opportunityIds
     * @return array<int, array<int, string>>
     */
    private function statusKeys(QueryBuilder $ids, array $opportunityIds): array
    {
        $keys = TreeKeyMaps::pairs(
            DB::table('quotes')
                ->join('quote_workflow_statuses', 'quote_workflow_statuses.id', '=', 'quotes.quote_workflow_status_id')
                ->whereIn('quotes.opportunity_id', $ids),
            'quotes.opportunity_id',
            'quote_workflow_statuses.quote_system_status_id',
        );
        $openId = DB::table('quote_system_statuses')->where('system_key', WorkflowStatusSystemKey::Open->value)->value('id');

        if ($openId === null) {
            return $keys;
        }

        $withQuotes = array_flip(DB::table('quotes')->whereIn('opportunity_id', $ids)->distinct()->pluck('opportunity_id')->map(intval(...))->all());

        foreach ($opportunityIds as $id) {
            if (! isset($withQuotes[(int) $id])) {
                $keys[(int) $id] = [(string) $openId];
            }
        }

        return $keys;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function lineCategories(QueryBuilder $ids): array
    {
        return TreeKeyMaps::pairs(DB::table('opportunity_product_lines')->whereIn('opportunity_id', $ids), 'opportunity_id', 'product_category_id');
    }
}
