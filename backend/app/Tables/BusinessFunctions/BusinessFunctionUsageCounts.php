<?php

namespace App\Tables\BusinessFunctions;

use App\Models\BusinessFunction;
use App\Services\ProductLines\EffectiveBusinessFunctions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The `*_count` columns of the `business-functions` grid (spec 0281): how many
 * records of each kind the system links to the function. Each count is a
 * correlated subquery in the SELECT list, so no JOIN multiplies the rows and
 * the generic engine sorts on the alias with a plain ORDER BY. The product
 * line tables count DISTINCT owners (D-6): an opportunity with two lines on
 * the same function counts once. Not filterable.
 */
final class BusinessFunctionUsageCounts
{
    /**
     * alias => [FROM, column matched to `business_functions.id`, COUNT() argument].
     * Constants only: nothing here comes from the request.
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    private const array SOURCES = [
        'users_count' => ['business_function_user', 'business_function_user.business_function_id', '*'],
        'product_categories_count' => ['product_categories', 'product_categories.business_function_id', '*'],
        'competences_count' => ['employment_product_lines', 'employment_product_lines.business_function_id', 'DISTINCT employment_product_lines.employment_profile_id'],
        'purchase_requests_count' => ['purchase_requests', 'purchase_requests.business_function_id', '*'],
        'children_count' => ['business_functions as child_functions', 'child_functions.parent_id', '*'],
    ];

    /**
     * alias => [rows table, owner column]: the records whose "funzione aziendale +
     * categoria" rows reach the function through their category, the business
     * function being computed on the fly (spec 0446), never read off the row.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const array PRODUCT_LINE_SOURCES = [
        'opportunities_count' => ['opportunity_product_lines', 'opportunity_id'],
        'projects_count' => ['project_product_lines', 'project_id'],
        'campaigns_count' => ['campaign_product_lines', 'campaign_id'],
    ];

    /** The rarer kinds, offered from the column picker only. */
    private const array HIDDEN = ['projects_count', 'campaigns_count', 'purchase_requests_count', 'children_count'];

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function columns(): array
    {
        return array_map(static fn (string $alias): array => [
            'id' => $alias,
            'label' => "businessFunctions.columns.{$alias}",
            'type' => 'number',
            'visible' => ! in_array($alias, self::HIDDEN, true),
            'sortable' => true,
            'filterable' => false,
        ], self::aliases());
    }

    /**
     * @param  Builder<BusinessFunction>  $query
     * @return Builder<BusinessFunction>
     */
    public static function apply(Builder $query): Builder
    {
        $query->select('business_functions.*');

        foreach (self::SOURCES as $alias => [$from, $foreignKey, $counted]) {
            $query->selectSub(
                DB::table($from)->selectRaw("COUNT({$counted})")->whereColumn($foreignKey, 'business_functions.id'),
                $alias,
            );
        }

        $categoryFunctions = app(EffectiveBusinessFunctions::class)->categoryFunctionTable();

        foreach (self::PRODUCT_LINE_SOURCES as $alias => [$table, $owner]) {
            $query->selectSub(
                DB::table($table)
                    ->joinSub($categoryFunctions, 'category_functions', 'category_functions.category_id', '=', "{$table}.product_category_id")
                    ->selectRaw("COUNT(DISTINCT {$table}.{$owner})")
                    ->whereColumn('category_functions.business_function_id', 'business_functions.id'),
                $alias,
            );
        }

        return $query;
    }

    /**
     * Every count column, in the catalogue order.
     *
     * @return array<int, string>
     */
    private static function aliases(): array
    {
        $aliases = array_keys(self::SOURCES);
        array_splice($aliases, 3, 0, array_keys(self::PRODUCT_LINE_SOURCES));

        return $aliases;
    }

    /**
     * @return array<string, int>
     */
    public static function summarize(BusinessFunction $row): array
    {
        $counts = [];

        foreach (self::aliases() as $alias) {
            $counts[$alias] = (int) $row->getAttribute($alias);
        }

        return $counts;
    }
}
