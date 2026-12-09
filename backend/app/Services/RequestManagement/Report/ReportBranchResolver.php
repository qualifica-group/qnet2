<?php

declare(strict_types=1);

namespace App\Services\RequestManagement\Report;

use App\Enums\CategoryUsageArea;
use App\Models\ProductCategory;
use App\Services\ProductCategories\ReportableInheritance;
use App\Services\ProductCategories\ReportColumnsInheritance;
use Illuminate\Support\Collection;

/**
 * Resolves the report branches (spec 0106, made dynamic by spec 0131): one
 * branch per EFFECTIVELY reportable product category (ReportableInheritance:
 * a child inherits its parent's flag unless it forces its own — user
 * directive 2026-09-18), in tree order — each level sorted by name — keyed by
 * the category id and expanded to its own reportable subtree, so a parent's
 * row covers its reportable children's requests too. A child forced off is
 * left out with its subtree, from its own row AND from its ancestors' rows.
 *
 * A category's active columns are its own EFFECTIVE `report_columns` (spec
 * 0141, resolved by ReportColumnsInheritance): its own selection, or its
 * nearest ancestor's (structural walk, reportable or not — so a report root
 * under a non-reportable configured parent, e.g. "Orientamento Specialistico"
 * under "APL", keeps its parent's columns), or none. This retires the
 * hardcoded `config('request-management-report.category_columns')` name map
 * (spec 0131 D-4-bis).
 *
 * The whole tree is read in ONE projection query and every subtree is walked
 * in memory. resolve() is meant to be called ONCE per request by the caller —
 * never re-resolved per row.
 */
final class ReportBranchResolver
{
    /** Between a parent category's name and its child's in `ReportBranch::$pathLabel`. */
    private const string PATH_SEPARATOR = ' - ';

    public function __construct(
        private readonly ReportableInheritance $reportable,
        private readonly ReportColumnsInheritance $columns,
    ) {}

    /**
     * @return array<int, ReportBranch>
     */
    public function resolve(): array
    {
        // Step 1: the whole tree, indexed by id, the effective report flag
        // and the effective columns of every node.
        $categories = ProductCategory::query()->get(['id', 'parent_id', 'name', 'is_reportable', 'report_columns', 'usage_area'])->keyBy('id');
        // Spec 0389 rev.2: a branch reserved to Opportunita' is never a report row.
        $reportable = $this->reportable->effectiveMap($categories);
        foreach ($categories as $id => $category) {
            $reportable[$id] = ($reportable[$id] ?? false) && $category->usage_area->allows(CategoryUsageArea::Requests);
        }
        $columnsMap = $this->columns->effectiveMap($categories);
        $childrenByParent = $categories
            ->filter(fn (ProductCategory $category): bool => $reportable[$category->id])
            ->groupBy('parent_id');

        // Step 2: the roots — reportable categories whose parent is not (a
        // reportable child is reached by the tree walk below anyway).
        $roots = $categories
            ->filter(fn (ProductCategory $category): bool => $reportable[$category->id] && ! ($reportable[$category->parent_id] ?? false))
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);

        // Step 3: each root, then its reportable subtree depth-first.
        $branches = [];
        foreach ($roots as $root) {
            $this->appendSubtree($root, 0, null, $categories, $columnsMap, $childrenByParent, $branches);
        }

        return $branches;
    }

    /**
     * The branch keys an actor may submit — the allow-list `category_keys.*`
     * is validated against (backend.md §8).
     *
     * @return array<int, string>
     */
    public function keys(): array
    {
        return array_map(static fn (ReportBranch $branch): string => $branch->key, $this->resolve());
    }

    /**
     * @param  Collection<int, ProductCategory>  $categories  the whole tree, keyed by id
     * @param  array<int, array<int, string>>  $columnsMap  effective columns per category id
     * @param  Collection<int|string, Collection<int, ProductCategory>>  $childrenByParent  reportable categories only
     * @param  array<int, ReportBranch>  $branches
     */
    private function appendSubtree(ProductCategory $category, int $depth, ?string $parentKey, Collection $categories, array $columnsMap, Collection $childrenByParent, array &$branches): void
    {
        $branches[] = ReportBranch::withColumns(
            key: (string) $category->id,
            label: $category->name,
            categoryIds: [$category->id, ...$this->descendantIds($category->id, $childrenByParent)],
            columns: $columnsMap[$category->id] ?? [],
            depth: $depth,
            parentKey: $parentKey,
            pathLabel: $this->pathLabel($category, $categories),
        );

        $children = $childrenByParent->get($category->id, collect())->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);
        foreach ($children as $child) {
            $this->appendSubtree($child, $depth + 1, (string) $category->id, $categories, $columnsMap, $childrenByParent, $branches);
        }
    }

    /**
     * The category's name preceded by its ancestors' (user request
     * 2026-12-04), walking the structural tree, so a parent left out of the
     * report still names its child: "APL - Orientamento specialistico". A
     * name already starting with its parent's ("GOL - Campania") does not
     * repeat it.
     *
     * @param  Collection<int, ProductCategory>  $categories  the whole tree, keyed by id
     */
    private function pathLabel(ProductCategory $category, Collection $categories): string
    {
        $path = $category->name;
        $childName = $category->name;
        $visited = [$category->id => true];
        $parent = $categories->get($category->parent_id);

        while ($parent !== null && ! isset($visited[$parent->id])) {
            $visited[$parent->id] = true;

            if (! str_starts_with(mb_strtolower($childName), mb_strtolower($parent->name).' ')) {
                $path = $parent->name.self::PATH_SEPARATOR.$path;
            }

            $childName = $parent->name;
            $parent = $categories->get($parent->parent_id);
        }

        return $path;
    }

    /**
     * @param  Collection<int|string, Collection<int, ProductCategory>>  $childrenByParent
     * @return array<int, int>
     */
    private function descendantIds(int $rootId, Collection $childrenByParent): array
    {
        $ids = [];
        $visited = [$rootId => true];
        $queue = $childrenByParent->get($rootId, collect())->pluck('id')->all();

        while ($queue !== []) {
            $currentId = array_shift($queue);

            if (isset($visited[$currentId])) {
                continue;
            }

            $visited[$currentId] = true;
            $ids[] = $currentId;
            array_push($queue, ...$childrenByParent->get($currentId, collect())->pluck('id')->all());
        }

        return $ids;
    }
}
