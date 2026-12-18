<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Enums\ProformaRequestKind;
use App\Enums\ProformaRequestStatus;
use App\Enums\QuoteLineType;
use App\Models\QuoteLine;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Loads the money sources of the legacy order figures for a page of commesse: one query per
 * source, never one per commessa (spec 0464, D-9).
 */
final class OrderMoneyLoader
{
    /** `invoices.old_source` of the legacy customer proformas; the Institution ones are not counted. */
    private const string CUSTOMER_PROFORMA_SOURCE = 'proformas';

    /**
     * Every line assigned to the commesse (the `quote_line_work_order` pivot, a line once even
     * when renewed), whatever its type: the reference offer is read off all of them.
     *
     * @param  list<int>  $orderIds
     * @return array<int, list<QuoteLine>> work order id => its distinct lines
     */
    public function lines(array $orderIds): array
    {
        $lines = QuoteLine::query()
            ->join('quote_line_work_order', 'quote_line_work_order.quote_line_id', '=', 'quote_lines.id')
            ->whereIn('quote_line_work_order.work_order_id', $orderIds)
            ->select('quote_lines.*', 'quote_line_work_order.work_order_id as assigned_work_order_id')
            ->with(['product.productTypology:id,code', 'commissions'])
            ->orderBy('quote_lines.id')
            ->get();

        $byOrder = [];

        foreach ($lines as $line) {
            $byOrder[(int) $line->assigned_work_order_id][$line->id] = $line;
        }

        return array_map(array_values(...), $byOrder);
    }

    /**
     * @param  list<int>  $orderIds
     * @param  array<int, list<QuoteLine>>  $lines  the result of lines()
     */
    public function load(array $orderIds, array $lines): OrderMoneyData
    {
        $revenue = array_map(
            static fn (array $own): array => array_values(array_filter($own, static fn (QuoteLine $line): bool => $line->line_type === QuoteLineType::Revenue)),
            $lines,
        );
        $revenueLines = collect($revenue)->flatten(1);
        $invoices = $this->invoices($orderIds);

        return new OrderMoneyData(
            revenueLines: $revenue,
            costsByOfferProduct: $this->costs($revenueLines->pluck('quote_id')->unique()->values()->all()),
            suppliedProductIds: $this->suppliedProducts($revenueLines->pluck('product_id')->unique()->values()->all()),
            progress: $this->progress($orderIds),
            invoiced: $invoices['net'],
            collected: $this->collected($invoices['ids']),
            purchased: $this->purchases($orderIds),
            issuedProforma: $this->issuedProforma($orderIds),
        );
    }

    /**
     * The legacy aggregates the cost rows of an offer by service: every cost line imputed to a
     * revenue line of the offer, summed per product of that revenue line.
     *
     * @param  list<int>  $quoteIds
     * @return array<string, string>
     */
    private function costs(array $quoteIds): array
    {
        $rows = DB::table('quote_lines as cost')
            ->join('quote_lines as revenue', 'revenue.id', '=', 'cost.offer_line_id')
            ->whereIn('cost.quote_id', $quoteIds)
            ->where('cost.line_type', QuoteLineType::Cost->value)
            ->get(['cost.quote_id', 'revenue.product_id', 'cost.quantity', 'cost.unit_price']);

        $totals = [];

        foreach ($rows as $row) {
            $key = self::costKey((int) $row->quote_id, $row->product_id === null ? null : (int) $row->product_id);
            $totals[$key] = OrderDecimal::add($totals[$key] ?? '0', OrderDecimal::mul(OrderDecimal::text($row->quantity), OrderDecimal::text($row->unit_price)));
        }

        return $totals;
    }

    public static function costKey(int $quoteId, ?int $productId): string
    {
        return $quoteId.':'.$productId;
    }

    /**
     * @param  list<int|null>  $productIds
     * @return array<int, true>
     */
    private function suppliedProducts(array $productIds): array
    {
        $ids = DB::table('product_suppliers')->whereIn('product_id', array_filter($productIds))->where('is_default', true)->pluck('product_id');

        return $ids->mapWithKeys(static fn (mixed $id): array => [(int) $id => true])->all();
    }

    /**
     * @param  list<int>  $orderIds
     * @return array<int, array{sum: int, last: string|null}>
     */
    private function progress(array $orderIds): array
    {
        $progress = [];

        foreach (DB::table('work_order_progress_entries')->whereIn('work_order_id', $orderIds)->get(['work_order_id', 'percentage', 'recorded_on']) as $entry) {
            $own = $progress[(int) $entry->work_order_id] ?? ['sum' => 0, 'last' => null];
            $date = $entry->recorded_on === null ? null : substr((string) $entry->recorded_on, 0, 10);
            $own['sum'] += (int) $entry->percentage;
            $own['last'] = $date !== null && ($own['last'] === null || $date > $own['last']) ? $date : $own['last'];
            $progress[(int) $entry->work_order_id] = $own;
        }

        return $progress;
    }

    /**
     * The legacy `proformas` of the customer: the imported ones, and the documents born in
     * qnet-2 for a consultancy proforma request (an Institution one is the legacy `proforma_ente`).
     *
     * @param  list<int>  $orderIds
     * @return array{net: array<int, string>, ids: array<int, int>} net totals per work order, invoice id => work order id
     */
    private function invoices(array $orderIds): array
    {
        $rows = DB::table('invoices')
            ->leftJoin('proforma_requests', 'proforma_requests.id', '=', 'invoices.proforma_request_id')
            ->whereIn('invoices.work_order_id', $orderIds)
            ->where(function ($source): void {
                $source->where('invoices.old_source', self::CUSTOMER_PROFORMA_SOURCE)
                    ->orWhere(function ($native): void {
                        $native->whereNull('invoices.old_source')->where(function ($kind): void {
                            $kind->whereNull('proforma_requests.kind')->orWhere('proforma_requests.kind', ProformaRequestKind::Consultancy->value);
                        });
                    });
            })
            ->get(['invoices.id', 'invoices.work_order_id', 'invoices.net_amount']);

        $net = [];
        $owners = [];

        foreach ($rows as $row) {
            $net[(int) $row->work_order_id] = OrderDecimal::add($net[(int) $row->work_order_id] ?? '0', OrderDecimal::text($row->net_amount));
            $owners[(int) $row->id] = (int) $row->work_order_id;
        }

        return ['net' => $net, 'ids' => $owners];
    }

    /**
     * @param  array<int, int>  $invoiceOwners  invoice id => work order id
     * @return array<int, string>
     */
    private function collected(array $invoiceOwners): array
    {
        $collected = [];

        foreach (DB::table('invoice_installments')->whereIn('invoice_id', array_keys($invoiceOwners))->get(['invoice_id', 'collected_amount']) as $row) {
            $owner = $invoiceOwners[(int) $row->invoice_id];
            $collected[$owner] = OrderDecimal::add($collected[$owner] ?? '0', OrderDecimal::text($row->collected_amount));
        }

        return $collected;
    }

    /**
     * @param  list<int>  $orderIds
     * @return array<int, string>
     */
    private function purchases(array $orderIds): array
    {
        $purchased = [];

        foreach (DB::table('purchase_orders')->whereIn('work_order_id', $orderIds)->get(['work_order_id', 'grand_total']) as $row) {
            $purchased[(int) $row->work_order_id] = OrderDecimal::add($purchased[(int) $row->work_order_id] ?? '0', OrderDecimal::text($row->grand_total));
        }

        return $purchased;
    }

    /**
     * @param  list<int>  $orderIds
     * @return array<int, true>
     */
    private function issuedProforma(array $orderIds): array
    {
        /** @var Collection<int, mixed> $ids */
        $ids = DB::table('proforma_requests')
            ->whereIn('work_order_id', $orderIds)
            ->where('status', ProformaRequestStatus::Issued->value)
            ->distinct()
            ->pluck('work_order_id');

        return $ids->mapWithKeys(static fn (mixed $id): array => [(int) $id => true])->all();
    }
}
