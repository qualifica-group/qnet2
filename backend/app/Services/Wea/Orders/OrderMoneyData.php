<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Models\QuoteLine;

/**
 * The money sources of the commesse of one page (spec 0464, D-9), loaded once for all of them:
 * the revenue lines, the costs and documents behind the legacy `importo_*`, `ricavi_*`,
 * `costi_*` and `fin_*` figures.
 */
final class OrderMoneyData
{
    /**
     * @param  array<int, list<QuoteLine>>  $revenueLines  work order id => its distinct revenue lines
     * @param  array<string, string>  $costsByOfferProduct  "offer id:product id" => cost lines imputed to that service
     * @param  array<int, true>  $suppliedProductIds  products with a default supplier
     * @param  array<int, array{sum: int, last: string|null}>  $progress  work order id => progress entries total and latest date
     * @param  array<int, string>  $invoiced  work order id => customer invoices net total
     * @param  array<int, string>  $collected  work order id => collected installments total
     * @param  array<int, string>  $purchased  work order id => purchase orders grand total
     * @param  array<int, true>  $issuedProforma  work orders with an issued proforma request
     */
    public function __construct(
        public readonly array $revenueLines,
        public readonly array $costsByOfferProduct,
        public readonly array $suppliedProductIds,
        public readonly array $progress,
        public readonly array $invoiced,
        public readonly array $collected,
        public readonly array $purchased,
        public readonly array $issuedProforma,
    ) {}
}
