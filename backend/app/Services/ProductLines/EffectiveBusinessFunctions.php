<?php

declare(strict_types=1);

namespace App\Services\ProductLines;

use App\Models\BusinessFunction;
use App\Services\ProductCategories\CategoryHierarchy;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The EFFECTIVE business function of every product category (its own, or the
 * nearest ancestor's), the one source of the business function of a
 * "funzione aziendale + categoria" row of opportunities, projects, campaigns
 * and commesse (spec 0446): computed on the fly, never stored on the row, so a
 * category moved or re-linked is seen at once everywhere.
 *
 * Read once per request (two queries for the whole tree, CategoryHierarchy)
 * and kept in memory; flush() drops the memo when a category or a business
 * function is written in the same request (ProductCategory/BusinessFunction
 * `saved`/`deleted`, ProductCategoryService after its mass updates).
 */
final class EffectiveBusinessFunctions
{
    /** @var array<int, array{id: int, name: string}|null>|null */
    private ?array $byCategory = null;

    /** @var array<int, BusinessFunction> */
    private array $models = [];

    public function __construct(private readonly CategoryHierarchy $hierarchy) {}

    /**
     * @return array{id: int, name: string}|null
     */
    public function forCategory(?int $categoryId): ?array
    {
        return $categoryId === null ? null : ($this->map()[$categoryId] ?? null);
    }

    /** The business function of $categoryId as a read-only model, the shape the old `businessFunction` relation gave. */
    public function modelForCategory(?int $categoryId): ?BusinessFunction
    {
        $summary = $this->forCategory($categoryId);

        if ($summary === null) {
            return null;
        }

        // As if read from the database: same connection, so `is()` and comparisons behave.
        $prototype = new BusinessFunction;

        return $this->models[$summary['id']] ??= $prototype->newFromBuilder($summary, $prototype->getConnection()->getName());
    }

    /**
     * Every category whose effective business function is one of $functionIds.
     *
     * @param  array<int, int|string>  $functionIds
     * @return array<int, int>
     */
    public function categoryIdsOf(array $functionIds): array
    {
        $wanted = array_flip(array_map(intval(...), $functionIds));
        $categoryIds = [];

        foreach ($this->map() as $categoryId => $summary) {
            if ($summary !== null && isset($wanted[$summary['id']])) {
                $categoryIds[] = $categoryId;
            }
        }

        return $categoryIds;
    }

    /**
     * Every category that has an effective business function.
     *
     * @return array<int, int>
     */
    public function categoryIdsWithFunction(): array
    {
        return array_keys(array_filter($this->map(), static fn (?array $summary): bool => $summary !== null));
    }

    /**
     * The category -> effective business function map as an inline derived
     * table (`category_id`, `business_function_id`), for the aggregates that
     * must stay in SQL (counts sorted by the database). Values are bound, never
     * interpolated; an empty tree yields a table with no rows.
     */
    public function categoryFunctionTable(): QueryBuilder
    {
        $rows = array_filter($this->map(), static fn (?array $summary): bool => $summary !== null);

        if ($rows === []) {
            return DB::query()->selectRaw('NULL as category_id, NULL as business_function_id')->whereRaw('1 = 0');
        }

        $table = null;

        foreach ($rows as $categoryId => $summary) {
            $row = DB::query()->selectRaw('? as category_id, ? as business_function_id', [$categoryId, $summary['id']]);
            $table = $table === null ? $row : $table->unionAll($row);
        }

        return $table;
    }

    public function flush(): void
    {
        $this->byCategory = null;
        $this->models = [];
    }

    /**
     * @return array<int, array{id: int, name: string}|null>
     */
    private function map(): array
    {
        return $this->byCategory ??= $this->hierarchy->effectiveBusinessFunctionSummaries();
    }
}
