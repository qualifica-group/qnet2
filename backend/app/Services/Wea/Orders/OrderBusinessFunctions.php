<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Models\BusinessFunction;
use App\Models\Opportunity;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\WorkOrder;
use App\Services\Wea\Support\LegacyFormat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The legacy `funzione_aziendale` of a commessa: the business functions of the product
 * categories of its opportunity (or, for a commessa born without an offer, of its own rows),
 * each category taking its own function or its nearest ancestor's, distinct, sorted, joined by ", ".
 */
final class OrderBusinessFunctions
{
    private const string SEPARATOR = ', ';

    /**
     * Legacy `gruppi_di_lavoro.description` by id (= `business_functions.old_id`): qnet-2 renamed
     * several of them, and the legacy API sent the original text.
     *
     * @var array<int, string>
     */
    private const array LEGACY_NAMES = [
        2 => 'ISO', 3 => 'SICUREZZA', 4 => 'SOA', 5 => 'GDPR', 6 => 'IT', 7 => 'BACK OFFICE', 8 => 'APL', 9 => 'MARKETING',
        10 => 'ACCREDITAMENTI', 11 => "CONTABILITA'", 12 => 'ISTRUZIONE', 13 => 'FORMAZIONE', 14 => 'UPPCG', 15 => 'COMMERCIALE',
        16 => 'FINANZA AGEVOLATA', 17 => 'GARE', 18 => 'HR', 19 => 'PIANIFICAZIONE', 20 => 'SEGRETERIA', 21 => '231',
        22 => 'AVVALIMENTI', 23 => 'HACCP', 24 => 'PROGETTAZIONE INTERNA', 25 => 'QUALITA', 26 => 'DIREZIONE GENERALE', 29 => 'TRAVEL',
    ];

    /**
     * @param  Collection<int, WorkOrder>  $orders
     * @param  Collection<int, Opportunity>  $opportunities
     * @param  Collection<int, Quote>  $quotes
     * @param  array<int, int|null>  $referenceQuoteIds
     * @return array<int, string|null> work order id => names
     */
    public function forOrders(Collection $orders, Collection $opportunities, Collection $quotes, array $referenceQuoteIds): array
    {
        $own = $this->categoryIds('work_order_product_lines', 'work_order_id', $orders->where('is_standalone', true)->modelKeys());
        $offer = $this->categoryIds('opportunity_product_lines', 'opportunity_id', $opportunities->modelKeys());

        if ($own === [] && $offer === []) {
            return [];
        }

        $functions = $this->categoryFunctionIds();
        $names = BusinessFunction::query()->get(['id', 'old_id', 'name'])
            ->mapWithKeys(static fn (BusinessFunction $function): array => [$function->id => self::LEGACY_NAMES[$function->old_id] ?? LegacyFormat::name($function->name)]);
        $result = [];

        foreach ($orders as $order) {
            $categoryIds = $order->is_standalone
                ? ($own[$order->id] ?? [])
                : ($offer[$quotes->get($referenceQuoteIds[$order->id] ?? 0)?->opportunity_id] ?? []);

            $functionNames = collect($categoryIds)
                ->map(static fn (int $categoryId): ?string => $names->get($functions[$categoryId] ?? 0))
                ->filter()
                ->unique()
                ->sort()
                ->values();

            $result[$order->id] = $functionNames->isEmpty() ? null : $functionNames->implode(self::SEPARATOR);
        }

        return $result;
    }

    /**
     * @param  list<int>  $ownerIds
     * @return array<int, list<int>> owner id => category ids
     */
    private function categoryIds(string $table, string $ownerColumn, array $ownerIds): array
    {
        $result = [];

        foreach (DB::table($table)->whereIn($ownerColumn, $ownerIds)->get([$ownerColumn, 'product_category_id']) as $row) {
            $result[(int) $row->{$ownerColumn}][] = (int) $row->product_category_id;
        }

        return $result;
    }

    /**
     * Category id => effective business function id (own, else the nearest ancestor's).
     *
     * @return array<int, int|null>
     */
    public function categoryFunctionIds(): array
    {
        $categories = ProductCategory::query()->get(['id', 'parent_id', 'business_function_id'])->keyBy('id');
        $result = [];

        foreach ($categories as $category) {
            $node = $category;
            $visited = [];

            while ($node !== null && $node->business_function_id === null && ! isset($visited[$node->id])) {
                $visited[$node->id] = true;
                $node = $categories->get($node->parent_id);
            }

            $result[$category->id] = $node?->business_function_id;
        }

        return $result;
    }
}
