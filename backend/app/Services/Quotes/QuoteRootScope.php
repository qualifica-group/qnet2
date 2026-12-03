<?php

declare(strict_types=1);

namespace App\Services\Quotes;

use App\Models\Opportunity;
use App\Models\OpportunityProductLine;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Products\ProductCategoryBranches;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Spec 0411: an offer created from Gestione Richieste is bound to ONE root
 * product category ("categoria madre", `quotes.root_product_category_id`) —
 * one offer per root of the request's product lines. A bound offer is
 * classified only by the opportunity lines under its root; an unbound one
 * (null, every pre-0411 offer) keeps reading all of them. Spec 0437: the
 * Offerte creation channels bind their offers the same way, and an unbound
 * offer's rows stay under the roots of the rows it already has.
 *
 * The one place that knows the rule, for both sides: the reads (in-memory
 * line filter, SQL constraint on joined `opportunity_product_lines`) and the
 * edit blocks (D-4, D-5). Root resolution reads the tree once per instance
 * (ProductCategoryBranches), never a query per line.
 */
final class QuoteRootScope
{
    public const string QUOTE_ROOT_COLUMN = 'quotes.root_product_category_id';

    /** D-4: a bound offer's product lines stay under its root. */
    public const string OTHER_ROOT_MESSAGE = 'This request belongs to the product category :root: its product lines must stay under it. For another product category create a new request.';

    /** D-5: the opportunity's roots are fixed by its bound offers. */
    public const string BOUND_ROOTS_MESSAGE = 'The offers of this opportunity are bound to the product categories :roots: the product lines cannot add or remove a parent product category. For another product category create a new request.';

    /** Spec 0432: an unbound request with old-catalogue lines keeps the roots it has. */
    public const string LEGACY_ROOTS_MESSAGE = 'This request has product lines of the old catalogue: its product lines can only be under :roots. For another product category create a new request.';

    /** D-6 / spec 0437 D-7: an offer row stays under the root(s) of its offer. */
    public const string OFFER_LINE_ROOT_MESSAGE = 'This offer belongs to the product category :root: the product ":product" belongs to another one.';

    /**
     * @var array<int, int>|null
     */
    private ?array $boundRootIds = null;

    public function __construct(private readonly ProductCategoryBranches $branches) {}

    public function rootIdOf(int $categoryId): int
    {
        return $this->branches->rootIdOf($categoryId);
    }

    /**
     * The category ids grouped by root, roots in order of first appearance.
     *
     * @param  array<int, int>  $categoryIds
     * @return array<int, array<int, int>> root id => its category ids
     */
    public function groupByRoot(array $categoryIds): array
    {
        $groups = [];

        foreach ($categoryIds as $categoryId) {
            $groups[$this->rootIdOf((int) $categoryId)][] = (int) $categoryId;
        }

        return $groups;
    }

    /**
     * The opportunity lines $quote is classified by. Assumes
     * `opportunity.productLines` is loaded (or loads it once).
     *
     * @return Collection<int, OpportunityProductLine>
     */
    public function linesOf(Quote $quote): Collection
    {
        if ($quote->opportunity_id === null) {
            return new Collection;
        }

        $lines = $quote->loadMissing('opportunity.productLines')->opportunity->productLines;

        return $this->filterLines($lines, $quote->root_product_category_id);
    }

    /**
     * @param  Collection<int, OpportunityProductLine>  $lines
     * @return Collection<int, OpportunityProductLine>
     */
    public function filterLines(Collection $lines, ?int $rootId): Collection
    {
        if ($rootId === null) {
            return $lines;
        }

        return $lines
            ->filter(fn (OpportunityProductLine $line): bool => $this->rootIdOf((int) $line->product_category_id) === $rootId)
            ->values();
    }

    /**
     * Restricts rows that join `opportunity_product_lines` onto `quotes` to
     * the lines each offer is classified by. No-op while no offer is bound.
     *
     * @param  Builder  $query  any builder whose rows carry both columns
     */
    public function constrainJoinedLines(Builder $query, string $lineCategoryColumn, string $quoteRootColumn = self::QUOTE_ROOT_COLUMN): void
    {
        $roots = $this->boundRootIds();

        if ($roots === []) {
            return;
        }

        $query->where(function (Builder $outer) use ($roots, $lineCategoryColumn, $quoteRootColumn): void {
            $outer->whereNull($quoteRootColumn);

            foreach ($roots as $rootId) {
                $outer->orWhere(fn (Builder $bound) => $bound
                    ->where($quoteRootColumn, $rootId)
                    ->whereIn($lineCategoryColumn, $this->branches->branchIds($rootId)));
            }
        });
    }

    /**
     * D-4: every submitted category of a bound offer sits under its root.
     *
     * @param  array<int, int>  $categoryIds
     *
     * @throws ValidationException
     */
    public function assertUnderRoot(array $categoryIds, int $rootId, string $errorField): void
    {
        foreach ($categoryIds as $categoryId) {
            if ($this->rootIdOf((int) $categoryId) !== $rootId) {
                throw ValidationException::withMessages([
                    $errorField => [__(self::OTHER_ROOT_MESSAGE, ['root' => $this->namesOf([$rootId])])],
                ]);
            }
        }
    }

    /**
     * Spec 0432: an UNBOUND request whose lines include an old-catalogue
     * category (`is_legacy`, on the category or on its root) is locked to the
     * roots of those lines; [] when none is legacy, so a new-catalogue request
     * stays free.
     *
     * @param  array<int, int>  $currentCategoryIds
     * @return array<int, int>
     */
    public function legacyRootIdsOf(array $currentCategoryIds): array
    {
        $rootIds = array_keys($this->groupByRoot($currentCategoryIds));

        $hasLegacy = $rootIds !== [] && ProductCategory::query()
            ->whereKey([...$currentCategoryIds, ...$rootIds])
            ->where('is_legacy', true)
            ->exists();

        return $hasLegacy ? $rootIds : [];
    }

    /**
     * Spec 0432: the roots a request's work panel offers when it is a legacy
     * one, by name; empty for a bound offer (D-4 locks it already) and for a
     * request of the new catalogue.
     *
     * @return Collection<int, ProductCategory>
     */
    public function legacyRootsOf(Quote $quote): Collection
    {
        if ($quote->root_product_category_id !== null) {
            return new Collection;
        }

        $categoryIds = $this->linesOf($quote)->pluck('product_category_id')->map(intval(...))->all();
        $rootIds = $this->legacyRootIdsOf($categoryIds);

        return $rootIds === []
            ? new Collection
            : ProductCategory::query()->whereKey($rootIds)->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Spec 0432: every submitted category of a legacy request sits under one
     * of the roots its persisted lines already have.
     *
     * @param  array<int, int>  $nextCategoryIds
     * @param  array<int, int>  $currentCategoryIds
     *
     * @throws ValidationException
     */
    public function assertWithinLegacyRoots(array $nextCategoryIds, array $currentCategoryIds, string $errorField): void
    {
        $rootIds = $this->legacyRootIdsOf($currentCategoryIds);

        if ($rootIds === []) {
            return;
        }

        foreach ($nextCategoryIds as $categoryId) {
            if (! in_array($this->rootIdOf((int) $categoryId), $rootIds, true)) {
                throw ValidationException::withMessages([
                    $errorField => [__(self::LEGACY_ROOTS_MESSAGE, ['roots' => $this->namesOf($rootIds)])],
                ]);
            }
        }
    }

    /**
     * D-5, relaxed by spec 0437 D-8: when $opportunity has bound offers, the
     * new line set keeps every bound root and adds no root the opportunity
     * does not have yet. A root without a bound offer (an offer created from
     * Offerte may cover one root of several) may stay or go.
     *
     * @param  array<int, int>  $nextCategoryIds
     *
     * @throws ValidationException
     */
    public function assertOpportunityKeepsBoundRoots(Opportunity $opportunity, array $nextCategoryIds, string $errorField): void
    {
        $bound = $opportunity->quotes()
            ->whereNotNull('root_product_category_id')
            ->distinct()
            ->pluck('root_product_category_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($bound === []) {
            return;
        }

        $current = array_keys($this->groupByRoot(
            $opportunity->productLines()->pluck('product_category_id')->map(intval(...))->all(),
        ));
        $next = array_keys($this->groupByRoot($nextCategoryIds));

        if (array_diff($bound, $next) === [] && array_diff($next, [...$current, ...$bound]) === []) {
            return;
        }

        sort($bound);

        throw ValidationException::withMessages([
            $errorField => [__(self::BOUND_ROOTS_MESSAGE, ['roots' => $this->namesOf($bound)])],
        ]);
    }

    /**
     * Spec 0437 D-7: the roots an offer's rows may use — its bound root, else
     * the roots of the products on its persisted offer rows; [] = free (no
     * row yet, or none with a category). Spec 0448: with an old-catalogue row
     * the roots of the request's product lines are allowed too. Reads
     * `offerLines.product` when loaded (the detail tree), one query otherwise.
     *
     * @return array<int, int>
     */
    public function offerRootIdsOf(Quote $quote): array
    {
        if ($quote->root_product_category_id !== null) {
            return [$quote->root_product_category_id];
        }

        if (! $quote->exists) {
            return [];
        }

        $categoryIds = $quote->relationLoaded('offerLines')
            ? $quote->offerLines->map(static fn (QuoteLine $line): ?int => $line->product?->category_id)->filter()->all()
            : Product::query()
                ->whereIn('id', $quote->offerLines()->reorder()->select('product_id'))
                ->whereNotNull('category_id')
                ->pluck('category_id')
                ->all();

        $categoryIds = array_map(intval(...), array_values(array_unique($categoryIds)));
        $rowRootIds = array_keys($this->groupByRoot($categoryIds));

        // Spec 0448: old-catalogue rows may move to the roots of the request's lines (the row is replaced in place).
        if ($this->legacyRootIdsOf($categoryIds) === []) {
            return $rowRootIds;
        }

        return array_values(array_unique([...$rowRootIds, ...$this->requestRootIdsOf($quote)]));
    }

    /**
     * @return array<int, int>
     */
    private function requestRootIdsOf(Quote $quote): array
    {
        if ($quote->opportunity_id === null) {
            return [];
        }

        $categoryIds = OpportunityProductLine::query()
            ->where('opportunity_id', $quote->opportunity_id)
            ->pluck('product_category_id')
            ->map(intval(...))
            ->all();

        return array_keys($this->groupByRoot($categoryIds));
    }

    /**
     * Spec 0437 D-7: offerRootIdsOf() by name, for the detail's catalogue lock.
     *
     * @return Collection<int, ProductCategory>
     */
    public function offerRootsOf(Quote $quote): Collection
    {
        $rootIds = $this->offerRootIdsOf($quote);

        return $rootIds === []
            ? new Collection
            : ProductCategory::query()->whereKey($rootIds)->orderBy('name')->get(['id', 'name']);
    }

    /**
     * D-6, extended by spec 0437 D-7: the products of an offer's rows sit
     * under the roots offerRootIdsOf() allows. A product without category is
     * not constrained.
     *
     * @param  iterable<int, Product>  $products
     *
     * @throws ValidationException
     */
    public function assertProductsWithinOfferRoots(Quote $quote, iterable $products, string $errorField): void
    {
        $rootIds = $this->offerRootIdsOf($quote);

        if ($rootIds === []) {
            return;
        }

        foreach ($products as $product) {
            if ($product->category_id !== null && ! in_array($this->rootIdOf((int) $product->category_id), $rootIds, true)) {
                throw ValidationException::withMessages([
                    $errorField => [__(self::OFFER_LINE_ROOT_MESSAGE, [
                        'root' => $this->namesOf($rootIds),
                        'product' => $product->name,
                    ])],
                ]);
            }
        }
    }

    /**
     * @return array<int, int>
     */
    private function boundRootIds(): array
    {
        return $this->boundRootIds ??= Quote::query()
            ->whereNotNull('root_product_category_id')
            ->distinct()
            ->pluck('root_product_category_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @param  array<int, int>  $categoryIds
     */
    private function namesOf(array $categoryIds): string
    {
        return ProductCategory::query()->whereKey($categoryIds)->orderBy('name')->pluck('name')->implode(', ');
    }
}
