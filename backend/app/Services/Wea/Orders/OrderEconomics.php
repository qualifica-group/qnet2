<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Enums\CommissionOrigin;
use App\Enums\CommissionRecipientRole;
use App\Models\QuoteLine;
use App\Models\QuoteLineCommission;
use App\Models\WorkOrder;
use App\Services\Wea\Support\LegacyFormat;

/**
 * The money figures of one legacy order row (OrderController subqueries, spec 0464), computed
 * with exact decimals from the lines, costs, documents and progress of the commessa and written
 * with the fixed scale of each legacy key. Every figure sums ALL the revenue lines of the
 * commessa, as the legacy does: the `filter_service` only decides which commesse appear.
 */
final class OrderEconomics
{
    private const string TYPOLOGY_INSTITUTION = 'institution';

    private const string TYPOLOGY_CONSULTANCY = 'consultancy';

    /** Roles whose commission is a cost of the commessa (the legacy agent, supervisor and signaler costs). */
    private const array COST_ROLES = [CommissionRecipientRole::Commercial, CommissionRecipientRole::Supervisor, CommissionRecipientRole::Reporter];

    private const string PERCENT_BASE = '100';

    /**
     * @return array<string, string>
     */
    public function figures(WorkOrder $workOrder, OrderMoneyData $money): array
    {
        // Step 1: totals over the revenue lines
        $lines = $this->lines($workOrder, $money);

        // Step 2: documents and progress
        $progress = $money->progress[$workOrder->id] ?? ['sum' => 0, 'last' => null];
        $percent = (string) $progress['sum'];
        $invoiced = $money->invoiced[$workOrder->id] ?? '0';
        $purchased = $money->purchased[$workOrder->id] ?? '0';
        $collected = $money->collected[$workOrder->id] ?? '0';

        // Step 3: derived figures, each with its legacy scale
        $revenueEconomic = OrderDecimal::div(OrderDecimal::mul($lines['revenue'], $percent), self::PERCENT_BASE);
        $costEconomic = OrderDecimal::div(OrderDecimal::mul($lines['cost'], $percent), self::PERCENT_BASE);

        return [
            'importo_ente' => OrderDecimal::fixed($lines['institution'], OrderDecimal::SCALE_COST),
            'importo_consulenza' => OrderDecimal::fixed($lines['consultancy'], OrderDecimal::SCALE_COST),
            'avanzamento_commessa' => $percent.'% - '.(LegacyFormat::date($progress['last'], LegacyFormat::DATE_DMY) ?? ''),
            'ricavi_stimati' => OrderDecimal::fixed($lines['revenue'], OrderDecimal::SCALE_REVENUE),
            'costi_stimati' => OrderDecimal::fixed($lines['cost'], OrderDecimal::SCALE_COST),
            'mol_stimato' => OrderDecimal::fixed(OrderDecimal::sub($lines['revenue'], $lines['cost']), OrderDecimal::SCALE_REVENUE),
            'ricavi_documentali' => OrderDecimal::fixed($invoiced, OrderDecimal::SCALE_MONEY),
            'costi_documentali' => OrderDecimal::fixed($purchased, OrderDecimal::SCALE_MONEY),
            'mol_documentale' => OrderDecimal::fixed(OrderDecimal::sub($invoiced, $purchased), OrderDecimal::SCALE_MONEY),
            'avanzamento_percentuale' => $percent,
            'ricavi_economici_perc' => OrderDecimal::fixed($revenueEconomic, OrderDecimal::SCALE_REVENUE_PERCENT),
            'costi_economici_perc' => OrderDecimal::fixed($costEconomic, OrderDecimal::SCALE_COST_PERCENT),
            'mol_economico_perc' => OrderDecimal::fixed(OrderDecimal::sub($revenueEconomic, $costEconomic), OrderDecimal::SCALE_REVENUE_PERCENT),
            'fin_incassi_tot' => OrderDecimal::fixed($collected, OrderDecimal::SCALE_MONEY),
            'fin_uscite_tot' => OrderDecimal::fixed('0', OrderDecimal::SCALE_MONEY),
            'fin_delta_tot' => OrderDecimal::fixed($collected, OrderDecimal::SCALE_MONEY),
        ];
    }

    /**
     * @return array{institution: string, consultancy: string, revenue: string, cost: string}
     */
    private function lines(WorkOrder $workOrder, OrderMoneyData $money): array
    {
        $totals = ['institution' => '0', 'consultancy' => '0', 'revenue' => '0', 'cost' => '0'];

        foreach ($money->revenueLines[$workOrder->id] ?? [] as $line) {
            $gross = OrderDecimal::mul(OrderDecimal::text((string) $line->quantity), OrderDecimal::text((string) $line->unit_price));
            $typology = $line->product?->productTypology?->code;

            if ($typology === self::TYPOLOGY_INSTITUTION) {
                $totals['institution'] = OrderDecimal::add($totals['institution'], $gross);
            } elseif ($typology === self::TYPOLOGY_CONSULTANCY) {
                $totals['consultancy'] = OrderDecimal::add($totals['consultancy'], $gross);
            }

            $totals['revenue'] = OrderDecimal::add($totals['revenue'], $this->revenueOf($line, $gross, $typology, $money));
            $totals['cost'] = OrderDecimal::add($totals['cost'], $this->costOf($workOrder, $line, $money));
        }

        return $totals;
    }

    /**
     * An Institution line with a default supplier is worth the supplier's share of its price (the
     * legacy `service_commissions` factor, read here from the line's supplier commission value
     * whatever its type, as the legacy treats a cost as a percentage); any other line its gross.
     */
    private function revenueOf(QuoteLine $line, string $gross, ?string $typology, OrderMoneyData $money): string
    {
        if ($typology !== self::TYPOLOGY_INSTITUTION || ! isset($money->suppliedProductIds[$line->product_id])) {
            return $gross;
        }

        $supplier = $line->commissions
            ->filter(static fn (QuoteLineCommission $commission): bool => $commission->recipient_role === CommissionRecipientRole::Supplier)
            ->sortBy('id')
            ->first();

        $share = OrderDecimal::text($supplier === null ? null : (string) $supplier->value);

        return OrderDecimal::div(OrderDecimal::mul(OrderDecimal::text((string) $line->unit_price), $share), self::PERCENT_BASE);
    }

    /**
     * The cost rows of the line's offer for the same service, plus the agent, supervisor and
     * signaler commissions. A migrated commessa counts only the manual commissions: the other
     * ones are computed by qnet-2 rules and did not exist in the legacy.
     */
    private function costOf(WorkOrder $workOrder, QuoteLine $line, OrderMoneyData $money): string
    {
        $cost = $money->costsByOfferProduct[OrderMoneyLoader::costKey($line->quote_id, $line->product_id)] ?? '0';

        foreach ($line->commissions as $commission) {
            if (! in_array($commission->recipient_role, self::COST_ROLES, true)) {
                continue;
            }

            if ($workOrder->old_id !== null && $commission->origin !== CommissionOrigin::ManualOverride) {
                continue;
            }

            $cost = OrderDecimal::add($cost, OrderDecimal::text((string) $commission->calculated_amount));
        }

        return $cost;
    }
}
