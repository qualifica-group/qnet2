<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Models\BusinessFunction;
use App\Services\ManagementControl\WorkOrderReferenceQuote;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * The service of a commessa none of whose revenue lines has a WeA code (spec 0464, D-19, user
 * decision 2026-12-17): the codes of its business functions, the same ones WeA reads in
 * `funzione_aziendale` (categories of the reference offer's opportunity, or of its own rows for a
 * commessa born without an offer), by name in `config('wea.business_function_service_codes')`;
 * ALTRO when none of its functions is listed.
 */
final class BusinessFunctionServiceCodes
{
    /** Legacy `spec_service` ALTRO. */
    public const int OTHER = 1;

    /** @var array<int, int>|null category id => code, memoised for the request */
    private ?array $codesByCategory = null;

    public function __construct(private readonly OrderBusinessFunctions $functions) {}

    /**
     * @param  Builder  $workOrders  a query on `work_orders`
     */
    public function constrain(Builder $workOrders, int $code): void
    {
        if ($code === self::OTHER) {
            $workOrders->whereNot(fn (Builder $any) => $this->hasCategory($any, array_keys($this->codesByCategory())));

            return;
        }

        $this->hasCategory($workOrders, array_keys(array_filter(
            $this->codesByCategory(),
            static fn (int $categoryCode): bool => $categoryCode === $code,
        )));
    }

    /**
     * @param  list<int>  $categoryIds
     */
    private function hasCategory(Builder $workOrders, array $categoryIds): void
    {
        $workOrders->where(function (Builder $rows) use ($categoryIds): void {
            $rows->where(function (Builder $own) use ($categoryIds): void {
                $own->where('work_orders.is_standalone', true)
                    ->whereExists(fn (Builder $lines) => $lines->selectRaw('1')
                        ->from('work_order_product_lines')
                        ->whereColumn('work_order_product_lines.work_order_id', 'work_orders.id')
                        ->whereIn('work_order_product_lines.product_category_id', $categoryIds));
            })->orWhere(function (Builder $offer) use ($categoryIds): void {
                $offer->where('work_orders.is_standalone', false)
                    ->whereExists(fn (Builder $lines) => $lines->selectRaw('1')
                        ->from('opportunity_product_lines')
                        ->join('quotes as reference_quotes', 'reference_quotes.opportunity_id', '=', 'opportunity_product_lines.opportunity_id')
                        ->whereRaw('reference_quotes.id = '.WorkOrderReferenceQuote::EXPRESSION)
                        ->whereIn('opportunity_product_lines.product_category_id', $categoryIds));
            });
        });
    }

    /**
     * @return array<int, int>
     */
    private function codesByCategory(): array
    {
        if ($this->codesByCategory !== null) {
            return $this->codesByCategory;
        }

        /** @var array<string, int> $codesByName */
        $codesByName = config('wea.business_function_service_codes', []);
        $codesByFunction = BusinessFunction::query()->get(['id', 'name'])
            ->mapWithKeys(static fn (BusinessFunction $function): array => [$function->id => $codesByName[$function->name] ?? null])
            ->all();

        return $this->codesByCategory = array_filter(array_map(
            static fn (?int $functionId): ?int => $functionId === null ? null : ($codesByFunction[$functionId] ?? null),
            $this->functions->categoryFunctionIds(),
        ));
    }
}
