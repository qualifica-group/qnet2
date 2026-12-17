<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Enums\QuoteLineType;
use App\Migrations\Sources\ProductsSource;
use App\Models\ProductCategory;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Collection;

/**
 * The WeA service code of a product (spec 0464): a legacy product keeps the
 * `spec_service` of its legacy service (`legacy_service_code`, D-10), a product
 * born in qnet-2 takes the code of its category or of the nearest ancestor named
 * in `config('wea.native_service_codes')` (D-11), and a category with no listed
 * name on its branch gives no code (D-12).
 */
final class ServiceCodeResolver
{
    /** @var array<int, int|null>|null category id => code, memoised for the request */
    private ?array $codesByCategory = null;

    /**
     * Keeps the commesse with at least one revenue line whose product has the code,
     * as the legacy `whereHas('orderservices.service', spec_service = X)`.
     *
     * @param  Builder  $workOrders  a query on `work_orders`
     */
    public function constrain(Builder $workOrders, int $code): void
    {
        $nativeCategoryIds = $this->nativeCategoryIds($code);

        $workOrders->whereExists(function ($lines) use ($code, $nativeCategoryIds): void {
            $lines->selectRaw('1')
                ->from('quote_line_work_order')
                ->join('quote_lines', 'quote_lines.id', '=', 'quote_line_work_order.quote_line_id')
                ->join('products', 'products.id', '=', 'quote_lines.product_id')
                ->whereColumn('quote_line_work_order.work_order_id', 'work_orders.id')
                ->where('quote_lines.line_type', QuoteLineType::Revenue->value)
                ->where(function ($product) use ($code, $nativeCategoryIds): void {
                    $product->where(function ($legacy) use ($code): void {
                        $legacy->where('products.old_source', ProductsSource::OLD_SOURCE)
                            ->where('products.legacy_service_code', $code);
                    })->orWhere(function ($native) use ($nativeCategoryIds): void {
                        $native->where(function ($notLegacy): void {
                            $notLegacy->whereNull('products.old_source')
                                ->orWhere('products.old_source', '!=', ProductsSource::OLD_SOURCE);
                        })->whereIn('products.category_id', $nativeCategoryIds);
                    });
                });
        });
    }

    /**
     * The code of one product: its legacy code, or its category's for a product born in qnet-2.
     */
    public function codeOf(?string $oldSource, ?int $legacyServiceCode, ?int $categoryId): ?int
    {
        if ($oldSource === ProductsSource::OLD_SOURCE) {
            return $legacyServiceCode;
        }

        return $categoryId === null ? null : ($this->codesByCategory()[$categoryId] ?? null);
    }

    /**
     * @return list<int>
     */
    private function nativeCategoryIds(int $code): array
    {
        return array_keys(array_filter($this->codesByCategory(), static fn (?int $categoryCode): bool => $categoryCode === $code));
    }

    /**
     * @return array<int, int|null>
     */
    private function codesByCategory(): array
    {
        if ($this->codesByCategory !== null) {
            return $this->codesByCategory;
        }

        /** @var array<string, int> $codesByName */
        $codesByName = config('wea.native_service_codes', []);
        $categories = ProductCategory::query()->get(['id', 'parent_id', 'name'])->keyBy('id');

        return $this->codesByCategory = $categories
            ->map(fn (ProductCategory $category): ?int => $this->nearestCode($category, $categories, $codesByName))
            ->all();
    }

    /**
     * @param  Collection<int, ProductCategory>  $categories
     * @param  array<string, int>  $codesByName
     */
    private function nearestCode(ProductCategory $category, Collection $categories, array $codesByName): ?int
    {
        $visited = [];

        for ($node = $category; $node !== null && ! isset($visited[$node->id]); $node = $categories->get($node->parent_id)) {
            $visited[$node->id] = true;

            if (isset($codesByName[$node->name])) {
                return $codesByName[$node->name];
            }
        }

        return null;
    }
}
