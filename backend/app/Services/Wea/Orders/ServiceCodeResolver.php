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
 * name on its branch gives no code (D-12). A commessa with no revenue line of a filter code takes
 * the codes of its business functions (D-19, BusinessFunctionServiceCodes).
 */
final class ServiceCodeResolver
{
    /** The `filter_service` codes (legacy OrderController::ALLOWED_SERVICES: 14 PROGETTI is not one). */
    public const array FILTER_CODES = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 15, 16, 17, 18];

    /** @var array<int, int|null>|null category id => code, memoised for the request */
    private ?array $codesByCategory = null;

    public function __construct(private readonly BusinessFunctionServiceCodes $fallback) {}

    /**
     * Keeps the commesse with at least one revenue line whose product has the code, as the
     * legacy `whereHas('orderservices.service', spec_service = X)`, and those with no revenue
     * line of any filter code whose business functions give the code (D-19).
     *
     * @param  Builder  $workOrders  a query on `work_orders`
     */
    public function constrain(Builder $workOrders, int $code): void
    {
        $workOrders->where(function (Builder $any) use ($code): void {
            // Step 1: a revenue line sells a product of the code (D-10, D-11)
            $any->whereExists(fn (Builder $lines) => $this->revenueLinesWith($lines, [$code]))
                // Step 2: no revenue line has a filter code: the code of the business functions (D-19)
                ->orWhere(function (Builder $uncoded) use ($code): void {
                    $uncoded->whereNotExists(fn (Builder $lines) => $this->revenueLinesWith($lines, self::FILTER_CODES));
                    $this->fallback->constrain($uncoded, $code);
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
     * The revenue lines of the commessa whose product has one of the codes.
     *
     * @param  list<int>  $codes
     */
    private function revenueLinesWith(Builder $lines, array $codes): void
    {
        $nativeCategoryIds = $this->nativeCategoryIds($codes);

        $lines->selectRaw('1')
            ->from('quote_line_work_order')
            ->join('quote_lines', 'quote_lines.id', '=', 'quote_line_work_order.quote_line_id')
            ->join('products', 'products.id', '=', 'quote_lines.product_id')
            ->whereColumn('quote_line_work_order.work_order_id', 'work_orders.id')
            ->where('quote_lines.line_type', QuoteLineType::Revenue->value)
            ->where(function (Builder $product) use ($codes, $nativeCategoryIds): void {
                $product->where(function (Builder $legacy) use ($codes): void {
                    $legacy->where('products.old_source', ProductsSource::OLD_SOURCE)
                        ->whereIn('products.legacy_service_code', $codes);
                })->orWhere(function (Builder $native) use ($nativeCategoryIds): void {
                    $native->where(function (Builder $notLegacy): void {
                        $notLegacy->whereNull('products.old_source')
                            ->orWhere('products.old_source', '!=', ProductsSource::OLD_SOURCE);
                    })->whereIn('products.category_id', $nativeCategoryIds);
                });
            });
    }

    /**
     * @param  list<int>  $codes
     * @return list<int>
     */
    private function nativeCategoryIds(array $codes): array
    {
        return array_keys(array_filter($this->codesByCategory(), static fn (?int $categoryCode): bool => in_array($categoryCode, $codes, true)));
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
