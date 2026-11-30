<?php

namespace App\Services\ProductCategories;

use App\DataObjects\Shared\ForSelectQuery;
use App\DataObjects\Shared\ForSelectResult;
use App\Enums\CategoryUsageArea;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Resolves the `product-categories` for-select standard (spec 0023, ADR
 * 0011), mirroring SourceService::forSelect: query + scoping to a subtree
 * (spec 0077 INV-1) + meta enrichment (EFFECTIVE business function and
 * management mode), all batched via CategoryHierarchy — never a query or a
 * hierarchy walk per row. Extracted out of ProductCategoryService (spec
 * 0077) as its own semantic boundary: the for-select resolution is a single
 * responsibility distinct from the category CRUD/tree authority.
 */
class ProductCategoryForSelectResolver
{
    /** The "Tutte" option of the root picker: no category has this id. */
    public const int ALL_ROOTS_ID = 0;

    /** What a user types to find that option, whatever its label's gender or language. */
    private const array ALL_ROOTS_SEARCH_TERMS = ['tutte', 'tutti', 'all'];

    public function __construct(
        private readonly CategoryHierarchy $hierarchy,
        private readonly CategoryActivity $activity,
    ) {}

    /**
     * Minimal, searchable, paginated product-category list. Every returned
     * item carries its EFFECTIVE business function (spec 0040 BR-4) as
     * `meta.business_function`, resolved in ONE batched CategoryHierarchy
     * call.
     *
     * Amendment rev.3: when `$query->businessFunctionId` is set, the base
     * query is scoped to the ids whose EFFECTIVE business function matches
     * (same batched CategoryHierarchy call, no query per row) — additive,
     * identical behaviour when the param is absent.
     *
     * Spec 0077: every item ALSO carries `meta.root_category_id` and
     * `meta.management_mode` (the EFFECTIVE, inherited mode), resolved in
     * ONE batched CategoryHierarchy::rootManagementModesFor() call. When
     * `$query->rootCategoryId` is set, the base query is scoped to that
     * root's subtree (INV-1) via the already-batched `descendantIds()` —
     * additive, identical behaviour when the param is absent.
     *
     * `$branchIds` (the sub-category filter of the list pages, user request
     * 2026-11-30): only the non-root categories among them; null = no scope.
     *
     * @param  array<int, int>|null  $branchIds
     */
    public function resolve(ForSelectQuery $query, ?array $branchIds = null): ForSelectResult
    {
        // Spec 0074 D-4: this endpoint feeds DESTINATION pickers only (the
        // structural ones read /tree), so the selectable filter is
        // unconditional — no opt-in param a future consumer could forget.
        // `ids[]` hydration runs its own query below and stays exempt (D-3a),
        // so an already-associated category keeps resolving in edit mode.
        //
        // Spec 0208 D-3/D-7: the activity filter (own flag + every ancestor's)
        // is applied by default too, but as an OPT-OUT: the advanced filters
        // of the grids pass `include_inactive` because history must stay
        // searchable. `is_selectable` is unaffected either way.
        $base = ProductCategory::query()->select(['id', 'name'])->where('is_selectable', true);

        if (! $query->includeInactive) {
            $this->excludeInactive($base);
        }

        if ($query->hasSearch()) {
            $base->where('name', 'like', '%'.$query->search.'%');
        }

        if ($query->businessFunctionId !== null) {
            $base->whereIn('id', $this->categoryIdsForBusinessFunction($query->businessFunctionId));
        }

        if ($query->rootCategoryId !== null) {
            $base->whereIn('id', $this->subtreeIds($query->rootCategoryId));
        }

        // The sub-category filter: the categories under the picked roots, never a root itself.
        if ($branchIds !== null) {
            $base->whereIn('id', $branchIds)->whereNotNull('parent_id');
        }

        // Spec 0389 rev.2: a grid filter lists only the categories of its module.
        if ($query->usageArea !== null) {
            $base->whereIn('usage_area', CategoryUsageArea::valuesVisibleIn($query->usageArea));
        }

        $total = (clone $base)->count();

        /** @var Collection<int, ProductCategory> $page */
        $page = $base->orderBy('name')
            ->orderBy('id')
            ->offset($query->offset)
            ->limit($query->limit)
            ->get();

        $items = $this->appendHydratedForSelectIds($page, $query);

        $this->attachEffectiveBusinessFunctionSummaries($items);
        $this->attachManagementModeSummaries($items);

        return new ForSelectResult(
            items: $items,
            total: $total,
            offset: $query->offset,
            limit: $query->limit,
        );
    }

    /**
     * @param  Builder<ProductCategory>  $base
     */
    private function excludeInactive(Builder $base): void
    {
        $inactiveIds = $this->activity->inactiveCategoryIds();

        if ($inactiveIds !== []) {
            $base->whereNotIn('id', $inactiveIds);
        }
    }

    /**
     * $rootCategoryId itself PLUS every one of its descendants (spec 0077
     * INV-1 scoping) — a single batched CategoryHierarchy call, never a walk
     * per row.
     *
     * @return array<int, int>
     */
    private function subtreeIds(int $rootCategoryId): array
    {
        return array_merge([$rootCategoryId], $this->hierarchy->descendantIds($rootCategoryId));
    }

    /**
     * The BRANCH picker (spec 0092 D-4): the categories a quote-workflow
     * branch criterion may point at — those with at least one child.
     *
     * Deliberately NOT resolve() with a relaxed filter: that endpoint feeds
     * DESTINATION pickers and its `is_selectable` filter stays unconditional
     * (spec 0074 D-4). A branch criterion is about the opposite population —
     * the containers that filter hides, `Consulenza` first among them — so it
     * gets its own scope and, having no consumer for them, none of the
     * business-function / management-mode meta.
     */
    public function resolveBranches(ForSelectQuery $query): ForSelectResult
    {
        // Spec 0208 D-5: no opt-out here, the criteria editor never needs
        // inactive branches (saved values still hydrate via `ids[]`).
        return $this->resolvePlain(ProductCategory::query()->select(['id', 'name'])->whereHas('children'), $query);
    }

    /**
     * The NODE picker (spec 0223 D-5): every category, containers and leaves
     * alike, `is_selectable` ignored — the commission configurator's category,
     * whose rule covers the whole branch. Inactive ones included (user decision
     * 2026-11-25): the [OLD] categories are inactive and still need their own
     * rules, kept apart from the current ones. A separate scope for the same
     * reason as resolveBranches(): resolve() keeps its selectable filter.
     */
    public function resolveNodes(ForSelectQuery $query): ForSelectResult
    {
        return $this->resolvePlain(ProductCategory::query()->select(['id', 'name']), $query, includeInactive: true);
    }

    /**
     * The ROOT picker of the grids' "Categoria madre" filter: first-level
     * categories only, `is_selectable` ignored because a root is usually a
     * container. Inactive ones stay listed, as in the other grid filters
     * (spec 0208 D-7), so history remains searchable. The "Tutte" option
     * leads the first page and, like a hydrated id, does not count in the total.
     * `$currentOnly` (spec 0374) keeps the non-legacy roots and drops "Tutte";
     * `$hideLinkedLegacy` hides the legacy roots linked to a current one.
     * `$onlyRootIds` (user directive 2026-11-12) keeps just those roots;
     * `$offerAllRoots` false drops "Tutte" where an empty filter already means it.
     *
     * @param  array<int, int>|null  $onlyRootIds
     */
    public function resolveRoots(ForSelectQuery $query, bool $currentOnly = false, bool $hideLinkedLegacy = false, ?array $onlyRootIds = null, bool $offerAllRoots = true): ForSelectResult
    {
        $roots = ProductCategory::query()->select(['id', 'name'])->whereNull('parent_id');

        if ($onlyRootIds !== null) {
            $roots->whereIn('id', $onlyRootIds);
        }

        if ($query->usageArea !== null) {
            $roots->whereIn('usage_area', CategoryUsageArea::valuesVisibleIn($query->usageArea));
        }

        // Spec 0374 D-12: a linked legacy root is reached through its current one.
        if ($hideLinkedLegacy) {
            $roots->where(static fn (Builder $linked) => $linked->where('is_legacy', false)->orWhereNull('current_category_id'));
        }

        // Spec 0374: the "Categoria attuale" picker lists the roots that are not legacy, without "Tutte".
        if ($currentOnly) {
            return $this->resolvePlain($roots->where('is_legacy', false), $query, includeInactive: true);
        }

        $result = $this->resolvePlain($roots, $query, includeInactive: true);

        if (! $offerAllRoots || ! $this->offersAllRoots($query)) {
            return $result;
        }

        $allRoots = (new ProductCategory)->forceFill(['id' => self::ALL_ROOTS_ID, 'name' => __('product_categories.all_roots')]);

        return new ForSelectResult(
            items: collect([$allRoots])->concat($result->items),
            total: $result->total,
            offset: $result->offset,
            limit: $result->limit,
        );
    }

    private function offersAllRoots(ForSelectQuery $query): bool
    {
        if (in_array(self::ALL_ROOTS_ID, $query->ids, true)) {
            return true;
        }

        if ($query->offset !== 0) {
            return false;
        }

        $search = mb_strtolower((string) $query->search);

        return $search === '' || array_filter(self::ALL_ROOTS_SEARCH_TERMS, static fn (string $term): bool => str_starts_with($term, $search)) !== [];
    }

    /**
     * Searchable, paginated `{id, name}` page plus the `ids[]` hydration,
     * without the business-function / management-mode meta. Active-only unless
     * the caller opts out.
     *
     * @param  Builder<ProductCategory>  $base
     */
    private function resolvePlain(Builder $base, ForSelectQuery $query, bool $includeInactive = false): ForSelectResult
    {
        if (! $includeInactive) {
            $this->excludeInactive($base);
        }

        if ($query->hasSearch()) {
            $base->where('name', 'like', '%'.$query->search.'%');
        }

        $total = (clone $base)->count();

        /** @var Collection<int, ProductCategory> $page */
        $page = $base->orderBy('name')
            ->orderBy('id')
            ->offset($query->offset)
            ->limit($query->limit)
            ->get();

        return new ForSelectResult(
            items: $this->appendHydratedForSelectIds($page, $query),
            total: $total,
            offset: $query->offset,
            limit: $query->limit,
        );
    }

    /**
     * Every category id whose EFFECTIVE business function is
     * $businessFunctionId (spec 0040 amendment rev.3) — a single batched
     * CategoryHierarchy call, never a query per row.
     *
     * @return array<int, int>
     */
    private function categoryIdsForBusinessFunction(int $businessFunctionId): array
    {
        $summaries = $this->hierarchy->effectiveBusinessFunctionSummaries();

        return array_keys(array_filter(
            $summaries,
            static fn (?array $summary): bool => ($summary['id'] ?? null) === $businessFunctionId,
        ));
    }

    /**
     * Stash each item's EFFECTIVE business function {id, name}|null as the
     * `business_function_summary` attribute (read by
     * ProductCategoryForSelectResource), resolved in a single batched
     * CategoryHierarchy call — never one hierarchy walk per item.
     *
     * @param  Collection<int, ProductCategory>  $items
     */
    private function attachEffectiveBusinessFunctionSummaries(Collection $items): void
    {
        if ($items->isEmpty()) {
            return;
        }

        $summaries = $this->hierarchy->effectiveBusinessFunctionSummaries();

        foreach ($items as $item) {
            $item->setAttribute('business_function_summary', $summaries[$item->id] ?? null);
        }
    }

    /**
     * Stash each item's branch root {root_id, management_mode} (spec 0077)
     * as the `root_management_mode` attribute (read by
     * ProductCategoryForSelectResource as `meta.root_category_id` /
     * `meta.management_mode`), resolved in a single batched CategoryHierarchy
     * call — never one hierarchy walk per item.
     *
     * @param  Collection<int, ProductCategory>  $items
     */
    private function attachManagementModeSummaries(Collection $items): void
    {
        if ($items->isEmpty()) {
            return;
        }

        $modes = $this->hierarchy->rootManagementModesFor($items->pluck('id')->all());

        foreach ($items as $item) {
            $item->setAttribute('root_management_mode', $modes[$item->id] ?? null);
        }
    }

    /**
     * Append the explicitly-requested `ids[]` (edit-mode hydration) that are
     * not already on the page, deduplicated. They bypass search AND the
     * selectable filter (spec 0074 D-3a — an edit form must still resolve the
     * label of a category that has since been made unselectable) and the same
     * id/name projection applies. Total is unaffected.
     *
     * @param  Collection<int, ProductCategory>  $page
     * @return Collection<int, ProductCategory>
     */
    private function appendHydratedForSelectIds(Collection $page, ForSelectQuery $query): Collection
    {
        if (! $query->hasIds()) {
            return $page;
        }

        $presentIds = $page->pluck('id')->all();
        $missingIds = array_values(array_diff($query->ids, $presentIds));

        if ($missingIds === []) {
            return $page;
        }

        /** @var Collection<int, ProductCategory> $hydrated */
        $hydrated = ProductCategory::query()
            ->select(['id', 'name'])
            ->whereIn('id', $missingIds)
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return $page->concat($hydrated);
    }
}
