<?php

declare(strict_types=1);

namespace App\Tables\Shared;

use App\Models\BusinessFunction;
use App\Services\ProductLines\EffectiveBusinessFunctions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * The "Funzione aziendale" filters and distinct values of the grids whose
 * records carry "funzione aziendale + categoria" rows (opportunities, projects,
 * campaigns, requests), on the business function computed on the fly from the
 * row's category (spec 0446): a function matches the rows whose category
 * belongs to it today, never a value stored on the row.
 *
 * `$linesRelation` is the Eloquent path to the rows (`productLines`,
 * `opportunity.productLines`, `project.productLines`); only allow-listed
 * internal constants are passed, never request input.
 */
final class ProductLineBusinessFunctionFilter
{
    private const string CATEGORY_COLUMN = 'product_category_id';

    /** Name of the "Funzione aziendale" advanced filter of the grids that have one. */
    public const string ADVANCED_FILTER = 'business_function';

    /** Same cap as the generic relation filter (AdvancedFilterApplier). */
    private const int MAX_VALUES = 500;

    public function __construct(private readonly EffectiveBusinessFunctions $functions) {}

    /**
     * Records with a row whose category belongs to one of $functionIds.
     *
     * @param  Builder<Model>  $query
     * @param  array<int, int|string>  $functionIds
     */
    public function whereFunctionIds(Builder $query, string $linesRelation, array $functionIds, string $boolean = 'and'): void
    {
        $categoryIds = $this->functions->categoryIdsOf($functionIds);

        $query->has($linesRelation, '>=', 1, $boolean, static function (Builder $lines) use ($categoryIds): void {
            $lines->whereIn($lines->qualifyColumn(self::CATEGORY_COLUMN), $categoryIds);
        });
    }

    /**
     * The advanced filter: one id or a list of business function ids; nothing chosen, no restriction.
     *
     * @param  Builder<Model>  $query
     */
    public function applyAdvancedFilter(Builder $query, string $linesRelation, mixed $value): void
    {
        $ids = array_slice(array_values(array_filter(
            is_array($value) ? $value : [$value],
            static fn (mixed $id): bool => is_scalar($id) && $id !== '',
        )), 0, self::MAX_VALUES);

        if ($ids !== []) {
            $this->whereFunctionIds($query, $linesRelation, $ids);
        }
    }

    /**
     * The set filter of the column: business function NAMES, plus the blank
     * entry for the records without any row having a business function.
     *
     * @param  Builder<Model>  $query
     * @param  array<int, string>  $names
     */
    public function whereFunctionNames(Builder $query, string $linesRelation, array $names, bool $matchesBlank): void
    {
        if ($names === [] && ! $matchesBlank) {
            return;
        }

        $functionIds = $this->idsOfNames($names);

        $query->where(function (Builder $group) use ($linesRelation, $names, $functionIds, $matchesBlank): void {
            if ($names !== []) {
                $this->whereFunctionIds($group, $linesRelation, $functionIds);
            }

            if ($matchesBlank) {
                $this->whereWithoutFunction($group, $linesRelation, 'or');
            }
        });
    }

    /**
     * Records without any row having a business function (the empty cell).
     *
     * @param  Builder<Model>  $query
     */
    public function whereWithoutFunction(Builder $query, string $linesRelation, string $boolean = 'and'): void
    {
        $withFunction = $this->functions->categoryIdsWithFunction();

        $query->doesntHave($linesRelation, $boolean, static function (Builder $lines) use ($withFunction): void {
            $lines->whereIn($lines->qualifyColumn(self::CATEGORY_COLUMN), $withFunction);
        });
    }

    /**
     * Business function ids of the given names (the set filter carries names).
     *
     * @param  array<int, string>  $names
     * @return array<int, int>
     */
    public function idsOfNames(array $names): array
    {
        return $names === [] ? [] : BusinessFunction::query()->whereIn('name', $names)->pluck('id')->map(intval(...))->all();
    }

    /**
     * Whether some record of $query has no row with a business function in any of $linesRelations: the blank entry of the set filter.
     *
     * @param  Builder<Model>  $query
     */
    public function hasRecordWithoutFunction(Builder $query, string ...$linesRelations): bool
    {
        $records = clone $query;

        foreach ($linesRelations as $linesRelation) {
            $this->whereWithoutFunction($records, $linesRelation);
        }

        return $records->exists();
    }

    /**
     * Distinct business function names of the rows selected by $lines (one
     * or more queries on a `*_product_lines` table), filtered by $search, sorted.
     *
     * @return array<int, string>
     */
    public function distinctNames(?string $search, int $limit, QueryBuilder ...$lines): array
    {
        $categoryIds = [];

        foreach ($lines as $query) {
            foreach ($query->distinct()->pluck(self::CATEGORY_COLUMN) as $categoryId) {
                $categoryIds[(int) $categoryId] = true;
            }
        }

        $names = [];

        foreach (array_keys($categoryIds) as $categoryId) {
            $function = $this->functions->forCategory($categoryId);

            if ($function !== null && ($search === null || $search === '' || mb_stripos($function['name'], $search) !== false)) {
                $names[$function['name']] = $function['name'];
            }
        }

        $names = array_values($names);
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);

        return array_slice($names, 0, $limit);
    }
}
