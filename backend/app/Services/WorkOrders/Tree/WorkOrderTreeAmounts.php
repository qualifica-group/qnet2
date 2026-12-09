<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\Tree;

use App\Enums\PurchaseInvoiceType;
use App\Services\Purchasing\CommittedOrderLineQuery;
use App\Services\WorkOrders\LineEffectiveRevenue;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The amounts of each commessa for the Albero (spec 0445, D-8/D-9), in integer
 * cents, one grouped query per source whatever the number of commesse:
 * - revenue: the effective revenue of its lines (LineEffectiveRevenue, the grid's `total_revenue`);
 * - cost: the actual cost of the Costi panel (manual costs + committed order
 *   lines + payable document lines, payslips excluded, as WorkOrderPassiveCostAggregator);
 * - collected: the collections of its active documents brought to the net
 *   amount (collected x net / total), so they compare with the net revenue.
 */
final class WorkOrderTreeAmounts
{
    /** Collected brought to the net of its document; constant text, no input. */
    private const string COLLECTED_NET_SQL = 'paid.collected * invoices.net_amount / invoices.total_amount';

    public function __construct(private readonly CommittedOrderLineQuery $committed) {}

    /**
     * @param  QueryBuilder  $ids  select of the commesse ids
     * @return array{revenue: array<int, int>, cost: array<int, int>, collected: array<int, int>}
     */
    public function load(QueryBuilder $ids): array
    {
        return [
            'revenue' => $this->revenue($ids),
            'cost' => $this->cost($ids),
            'collected' => $this->collected($ids),
        ];
    }

    /**
     * @return array<int, int>
     */
    private function revenue(QueryBuilder $ids): array
    {
        // The per-line amount in a derived table: MySQL refuses the correlated commission subquery inside a GROUP BY.
        $lines = DB::table('quote_line_work_order')
            ->join('quote_lines', 'quote_lines.id', '=', 'quote_line_work_order.quote_line_id')
            ->whereIn('quote_line_work_order.work_order_id', $ids)
            ->select('quote_line_work_order.work_order_id')
            ->selectRaw(LineEffectiveRevenue::LINE_SQL.' as amount', LineEffectiveRevenue::sqlBindings());
        $rows = DB::query()
            ->fromSub($lines, 'line_revenues')
            ->groupBy('work_order_id')
            ->selectRaw('work_order_id as group_id, SUM(amount) as total')
            ->get();

        return $rows->mapWithKeys(static fn (object $row): array => [(int) $row->group_id => (int) round((float) $row->total * 100)])->all();
    }

    /**
     * @return array<int, int>
     */
    private function cost(QueryBuilder $ids): array
    {
        $payslips = DB::table('purchase_invoices')->where('document_type', PurchaseInvoiceType::Payslip->value)->select('id');
        $sources = [
            $this->committed->centsBy(DB::table('work_order_costs')->whereIn('work_order_id', $ids), 'net_amount', 'work_order_id'),
            $this->committed->committedCentsBy($this->committed->lines()->whereIn('purchase_order_lines.work_order_id', $ids), 'purchase_order_lines.work_order_id'),
            $this->committed->centsBy(DB::table('purchase_invoice_lines')->whereIn('work_order_id', $ids)->whereNotIn('purchase_invoice_id', $payslips), 'net_amount', 'work_order_id'),
        ];
        $cost = [];

        foreach ($sources as $source) {
            foreach ($source as $workOrderId => $cents) {
                $cost[$workOrderId] = ($cost[$workOrderId] ?? 0) + $cents;
            }
        }

        return $cost;
    }

    /**
     * @return array<int, int>
     */
    private function collected(QueryBuilder $ids): array
    {
        $paid = DB::table('invoice_installments')
            ->groupBy('invoice_id')
            ->select('invoice_id')
            ->selectRaw('SUM(collected_amount) as collected');
        $documents = DB::table('invoices')
            ->joinSub($paid, 'paid', 'paid.invoice_id', '=', 'invoices.id')
            ->whereIn('invoices.work_order_id', $ids)
            ->where('invoices.total_amount', '<>', 0);

        return $this->committed->centsBy($documents, self::COLLECTED_NET_SQL, 'invoices.work_order_id');
    }
}
