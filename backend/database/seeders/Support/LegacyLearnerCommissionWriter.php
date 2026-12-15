<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Models\Registry;
use Closure;
use Integrations\Formalab\Models\FormalabLearnerCommission;
use Integrations\Formalab\Services\LearnerStatement\CommissionBook;

/**
 * The learners' partner commissions as the legacy statement has them (spec 0427
 * D-8 revised): percentage, amount and supplier of the row the legacy reads for a
 * tax code, copied as they are into `formalab_learner_commissions` (a negative amount
 * too: the legacy computes it when a class's profit per learner is negative). The supplier
 * is the legacy company found by `old_id`. A tax code that already has a row in
 * qnet-2 keeps it.
 */
final class LegacyLearnerCommissionWriter
{
    /** @var array{written: int, kept: int} */
    private array $totals = ['written' => 0, 'kept' => 0];

    /**
     * @param  list<array<string, mixed>>  $items  legacy `learner-commercial-partners` items
     * @param  Closure(string): void  $warn
     */
    public function write(array $items, Closure $warn): void
    {
        // Step 1: the commissions by tax code, and their suppliers by legacy id
        $commissions = [];
        foreach ($items as $item) {
            if (is_array($item['commission'] ?? null) && is_string($item['tax_code'] ?? null)) {
                $commissions[CommissionBook::normalize($item['tax_code'])] = $item['commission'];
            }
        }

        $suppliers = Registry::query()
            ->whereIn('old_id', array_filter(array_map(intval(...), array_column($commissions, 'supplier_registry_id'))))
            ->toBase()->pluck('id', 'old_id')->all();
        $existing = FormalabLearnerCommission::query()->whereIn('tax_code', array_keys($commissions))->pluck('tax_code')->flip();

        // Step 2: a new row per tax code still without one
        foreach ($commissions as $taxCode => $commission) {
            if ($existing->has($taxCode)) {
                $this->totals['kept']++;

                continue;
            }

            FormalabLearnerCommission::query()->create(['tax_code' => $taxCode, ...$this->values($commission, $suppliers, $warn)]);
            $this->totals['written']++;
        }
    }

    /**
     * @return array{written: int, kept: int}
     */
    public function totals(): array
    {
        return $this->totals;
    }

    /**
     * @param  array<string, mixed>  $commission
     * @param  array<int|string, int>  $suppliers  legacy company id => registry id
     * @param  Closure(string): void  $warn
     * @return array{percentage: ?float, amount: ?float, supplier_registry_id: ?int}
     */
    private function values(array $commission, array $suppliers, Closure $warn): array
    {
        $percentage = is_numeric($commission['percentage'] ?? null) ? (float) $commission['percentage'] : null;
        $amount = is_numeric($commission['amount'] ?? null) ? (float) $commission['amount'] : null;
        $supplierId = isset($commission['supplier_registry_id']) ? (int) $commission['supplier_registry_id'] : null;

        if ($percentage !== null && ($percentage < 0 || $percentage > 100)) {
            $warn(sprintf('Percentuale %s fuori da 0-100, non riportata.', $percentage));
            $percentage = null;
        }

        if ($supplierId !== null && ! isset($suppliers[$supplierId])) {
            $warn(sprintf('Fornitore legacy %d non migrato.', $supplierId));
        }

        return [
            'percentage' => $percentage,
            'amount' => $amount,
            'supplier_registry_id' => $supplierId === null ? null : ($suppliers[$supplierId] ?? null),
        ];
    }
}
