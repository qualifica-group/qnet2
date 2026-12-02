<?php

declare(strict_types=1);

namespace App\Services\WorkOrders;

use App\Enums\CommissionRecipientRole;
use App\Enums\SupplierCommissionDirection;
use App\Models\QuoteLine;
use App\Models\QuoteLineCommission;

/**
 * The effective revenue of a commessa's REVENUE line (spec 0202, D-8/D-11),
 * shared by the Dati contrattuali tab and the Costi comparison so the two can
 * never diverge: a line whose frozen supplier commission direction is
 * RECEIVED earns only its supplier commission, every other line its net
 * amount. Amounts are integer cents; the caller eager loads `commissions`.
 */
final class LineEffectiveRevenue
{
    /**
     * The same rule for one `quote_lines` row in SQL, for the aggregates (the
     * commesse grid's `total_revenue`, the Albero, spec 0445): amount in euros,
     * bindings from sqlBindings(). Constant text, no input.
     */
    public const string LINE_SQL = 'CASE WHEN quote_lines.supplier_commission_direction = ? THEN COALESCE((
                SELECT SUM(quote_line_commissions.calculated_amount) FROM quote_line_commissions
                WHERE quote_line_commissions.quote_line_id = quote_lines.id AND quote_line_commissions.recipient_role = ?
            ), 0) ELSE quote_lines.net_amount END';

    /**
     * @return array<int, string>
     */
    public static function sqlBindings(): array
    {
        return [SupplierCommissionDirection::Received->value, CommissionRecipientRole::Supplier->value];
    }

    public function cents(QuoteLine $line): int
    {
        if ($line->supplier_commission_direction !== SupplierCommissionDirection::Received) {
            return $this->toCents($line->net_amount);
        }

        return $this->supplierCommissionCents($line);
    }

    public function supplierCommissionCents(QuoteLine $line): int
    {
        return $line->commissions
            ->filter(fn (QuoteLineCommission $commission): bool => $commission->recipient_role === CommissionRecipientRole::Supplier)
            ->sum(fn (QuoteLineCommission $commission): int => $this->toCents($commission->calculated_amount));
    }

    private function toCents(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
