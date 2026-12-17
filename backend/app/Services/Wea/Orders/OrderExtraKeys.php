<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Models\WorkOrder;
use App\Services\WorkOrders\WorkOrderTypeAccess;
use Illuminate\Support\Collection;

/**
 * The keys WeA reads on every commessa whatever its `filter_service` (spec 0464, D-17, WeA brief):
 * the legacy gave them only in some blocks. A block that already has one of them keeps its own
 * legacy value (Formazione `gia_incassato` is advance + balance); elsewhere the money comes from
 * the common figures: estimated revenue and costs, collected = the invoice collections.
 */
final class OrderExtraKeys
{
    public function __construct(private readonly OrderPayments $payments) {}

    /**
     * @param  Collection<int, WorkOrder>  $workOrders  the page
     * @param  array<int, array<string, mixed>>  $commonRows  work order id => its common keys
     * @return array<int, array<string, mixed>> work order id => the extra keys
     */
    public function rows(Collection $workOrders, array $commonRows): array
    {
        $payments = $this->payments->of($workOrders);
        $rows = [];

        foreach ($workOrders as $workOrder) {
            $common = $commonRows[$workOrder->id];

            $rows[$workOrder->id] = [
                'totale_ricavi' => $common['ricavi_stimati'],
                'totale_costi' => $common['costi_stimati'],
                'mol_effettivo' => $common['mol_stimato'],
                'gia_incassato' => $common['fin_incassi_tot'],
                'da_incassare' => OrderDecimal::fixed(OrderDecimal::sub($common['ricavi_stimati'], $common['fin_incassi_tot']), OrderDecimal::SCALE_MONEY),
                'stato_pagamento' => $payments[$workOrder->id]['status'] ?? '',
                'link' => $this->link($workOrder),
            ];
        }

        return $rows;
    }

    /** The commessa's page in the qnet-2 app, in the module of its type. */
    private function link(WorkOrder $workOrder): string
    {
        return rtrim((string) config('app.frontend_url'), '/').WorkOrderTypeAccess::pathFor($workOrder->type, $workOrder->id);
    }
}
