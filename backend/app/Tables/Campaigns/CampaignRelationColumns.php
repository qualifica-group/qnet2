<?php

namespace App\Tables\Campaigns;

use App\Tables\Concerns\HandlesBlankSetFilter;
use App\Tables\Shared\ProductLineBusinessFunctionFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The `business_function`/`product_category` AGGREGATED (to-many) derived
 * columns for the `campaigns` domain (spec 0094), extracted out of
 * CampaignsTableDefinition (file-size split, engineering.md §6), mirroring
 * OpportunityRelationColumns::AGGREGATED_RELATIONS. Unlike the Project/
 * Opportunity siblings, a campaign's EFFECTIVE rows are its OWN
 * (`campaign_product_lines`) when standalone, or the linked project's
 * (`project_product_lines`) when derived (BR-2, AC-027) — so every
 * operation here is an own-OR-project union, the SAME own-or-through-project
 * pattern already used for `pipeline_status` (CampaignPipelineStatusResolver).
 */
final class CampaignRelationColumns
{
    use HandlesBlankSetFilter;

    /**
     * Maximum number of names honoured in a derived-column set filter. Caps
     * the WHERE IN cardinality (defence in depth); excess values ignored.
     */
    private const int MAX_FILTER_VALUES = 200;

    /**
     * @var array<string, array{ownRelation: string, projectRelation: string, table: string, fk: string}>
     */
    private const array AGGREGATED_RELATIONS = [
        'product_category' => [
            'ownRelation' => 'productLines.productCategory',
            'projectRelation' => 'project.productLines.productCategory',
            'table' => 'product_categories',
            'fk' => 'product_category_id',
        ],
    ];

    /** Computed on the fly from the rows' categories (spec 0446), own or the linked project's. */
    private const string BUSINESS_FUNCTION_COLUMN = 'business_function';

    private const string OWN_LINES = 'productLines';

    private const string PROJECT_LINES = 'project.productLines';

    public function __construct(private readonly ProductLineBusinessFunctionFilter $businessFunctionFilter) {}

    /**
     * The `product_category`/`business_function` set filters: a campaign
     * matches when EITHER its own `productLines` OR its linked project's
     * carries a matching name (own-or-through-project, BR-2). Returns false
     * for any other column id.
     *
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $filter
     */
    public function applyFilter(Builder $query, string $columnId, array $filter): bool
    {
        if ($columnId === self::BUSINESS_FUNCTION_COLUMN) {
            $this->applyBusinessFunctionFilter($query, $this->filterValues($filter), $this->matchesBlankEntry($filter));

            return true;
        }

        $config = self::AGGREGATED_RELATIONS[$columnId] ?? null;

        if ($config === null) {
            return false;
        }

        $values = $this->filterValues($filter);
        $matchesBlank = $this->matchesBlankEntry($filter);

        if ($values === [] && ! $matchesBlank) {
            return true;
        }

        $query->where(function (Builder $group) use ($config, $values, $matchesBlank): void {
            if ($values !== []) {
                $group->whereHas($config['ownRelation'], static function (Builder $relatedQuery) use ($values): void {
                    $relatedQuery->whereIn('name', $values);
                })->orWhereHas($config['projectRelation'], static function (Builder $relatedQuery) use ($values): void {
                    $relatedQuery->whereIn('name', $values);
                });
            }

            // The blank entry ("(Vuoti)"): neither the campaign's own product
            // lines nor the linked project's reach that related row.
            if ($matchesBlank) {
                $group->orWhere(static function (Builder $blank) use ($config): void {
                    $blank->whereDoesntHave($config['ownRelation'])
                        ->whereDoesntHave($config['projectRelation']);
                });
            }
        });

        return true;
    }

    /**
     * Neither AGGREGATED column is sortable (AC-025/AC-027): no single
     * related row to order by.
     */
    public function isSortable(string $columnId): bool
    {
        return $columnId !== self::BUSINESS_FUNCTION_COLUMN && ! array_key_exists($columnId, self::AGGREGATED_RELATIONS);
    }

    /**
     * Excel-like distinct values (spec 0004/0005, AC-026): the union of
     * names reachable via the campaigns' OWN `campaign_product_lines` and
     * via their linked projects' `project_product_lines`, scoped to the
     * campaigns matching $query.
     *
     * @param  Builder<Model>  $query
     * @return array<int, string|null>|null
     */
    public function distinctValues(string $columnId, ?string $search, Builder $query, int $limit): ?array
    {
        if ($columnId === self::BUSINESS_FUNCTION_COLUMN) {
            return $this->withBlankEntry(
                $this->businessFunctionFilter->distinctNames(
                    $search,
                    $limit,
                    DB::table('campaign_product_lines')->whereIn('campaign_id', (clone $query)->select('id')),
                    DB::table('project_product_lines')->whereIn('project_id', (clone $query)->whereNotNull('project_id')->select('project_id')),
                ),
                $search,
                fn (): bool => $this->businessFunctionFilter->hasRecordWithoutFunction($query, self::OWN_LINES, self::PROJECT_LINES),
            );
        }

        $config = self::AGGREGATED_RELATIONS[$columnId] ?? null;

        if ($config === null) {
            return null;
        }

        $campaignIds = (clone $query)->select('id');
        $linkedProjectIds = (clone $query)->whereNotNull('project_id')->pluck('project_id');

        $ownNames = DB::table('campaign_product_lines')
            ->join($config['table'], "{$config['table']}.id", '=', "campaign_product_lines.{$config['fk']}")
            ->whereIn('campaign_product_lines.campaign_id', $campaignIds)
            ->pluck("{$config['table']}.name");

        $projectNames = DB::table('project_product_lines')
            ->join($config['table'], "{$config['table']}.id", '=', "project_product_lines.{$config['fk']}")
            ->whereIn('project_product_lines.project_id', $linkedProjectIds)
            ->pluck("{$config['table']}.name");

        $names = $ownNames->merge($projectNames)
            ->map(static fn (mixed $name): string => (string) $name)
            ->unique();

        if ($search !== null && $search !== '') {
            $names = $names->filter(fn (string $name): bool => stripos($name, $search) !== false);
        }

        return $this->withBlankEntry(
            $names->sort()->values()->take($limit)->all(),
            $search,
            fn (): bool => (clone $query)
                ->whereDoesntHave($config['ownRelation'])
                ->whereDoesntHave($config['projectRelation'])
                ->exists(),
        );
    }

    /**
     * A campaign matches a business function through its own rows OR its
     * linked project's (BR-2); blank = neither has a row with a function.
     *
     * @param  Builder<Model>  $query
     * @param  array<int, string>  $names
     */
    private function applyBusinessFunctionFilter(Builder $query, array $names, bool $matchesBlank): void
    {
        if ($names === [] && ! $matchesBlank) {
            return;
        }

        $functionIds = $this->businessFunctionFilter->idsOfNames($names);

        $query->where(function (Builder $group) use ($names, $functionIds, $matchesBlank): void {
            if ($names !== []) {
                $this->businessFunctionFilter->whereFunctionIds($group, self::OWN_LINES, $functionIds);
                $this->businessFunctionFilter->whereFunctionIds($group, self::PROJECT_LINES, $functionIds, 'or');
            }

            if ($matchesBlank) {
                $group->orWhere(function (Builder $blank): void {
                    $this->businessFunctionFilter->whereWithoutFunction($blank, self::OWN_LINES);
                    $this->businessFunctionFilter->whereWithoutFunction($blank, self::PROJECT_LINES);
                });
            }
        });
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<int, string>
     */
    private function filterValues(array $filter): array
    {
        $values = $filter['values'] ?? null;

        if (! is_array($values)) {
            return [];
        }

        return array_slice(array_values(array_filter(
            $values,
            static fn ($value): bool => is_string($value) && $value !== '',
        )), 0, self::MAX_FILTER_VALUES);
    }
}
