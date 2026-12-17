<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Models\WorkOrder;
use App\Services\Wea\Orders\Blocks\Support\LegacyOrderLabels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The payment fields of the legacy `orderisos` (stato_pagamento, accordo_pagamento, insoluti),
 * read from the payment lines of the commesse of a page in one query (spec 0464).
 */
final class OrderPayments
{
    /**
     * Per commessa: the first status set among its lines (legacy label), the first payment
     * agreement, "unpaid" if any line is (the import writes the same value on every line).
     *
     * @param  Collection<int, WorkOrder>  $workOrders
     * @return array<int, array{status: string, agreement: ?string, unpaid: bool}>
     */
    public function of(Collection $workOrders): array
    {
        $lines = DB::table('work_order_line_payments as line')
            ->leftJoin('work_order_payment_statuses as status', 'status.id', '=', 'line.work_order_payment_status_id')
            ->whereIn('line.work_order_id', $workOrders->pluck('id')->all())
            ->orderBy('line.id')
            ->get(['line.work_order_id', 'status.old_id as status_code', 'line.payment_agreement', 'line.has_unpaid']);

        $payments = [];

        foreach ($lines as $line) {
            $payment = &$payments[$line->work_order_id];
            $payment ??= ['status' => '', 'agreement' => null, 'unpaid' => false];

            if ($payment['status'] === '' && $line->status_code !== null) {
                $payment['status'] = LegacyOrderLabels::PAYMENT_STATUS[(int) $line->status_code] ?? '';
            }

            $payment['agreement'] ??= $line->payment_agreement === '' ? null : $line->payment_agreement;
            $payment['unpaid'] = $payment['unpaid'] || (bool) $line->has_unpaid;
            unset($payment);
        }

        return $payments;
    }
}
