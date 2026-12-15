<?php

declare(strict_types=1);

namespace Integrations\Formalab\Services\LearnerStatement;

use App\Models\WorkOrder;
use App\Models\WorkOrderCost;
use Illuminate\Support\Collection;

/**
 * The cost side of the prospetto (spec 0427 D-10): the ACTUAL costs of the
 * work order (Amministrazione > Costi), not the quote's cost lines the legacy
 * read. A learner cost is a "learner cost" product attributed to the learner
 * revenue line; the partner commission product stays out of the costs.
 * Amounts are the net amounts, summed as integer cents.
 */
final class CostFigures
{
    /** Legacy employee costs (quotationemployees) come first and carry no note. */
    private const string EMPLOYEE_SOURCE = 'user_levels';

    /**
     * @param  Collection<int, WorkOrderCost>  $costs
     */
    private function __construct(private readonly Collection $costs) {}

    public static function of(WorkOrder $workOrder): self
    {
        return new self(WorkOrderCost::query()
            ->with(['product:id,name,old_source,old_id', 'quoteLine.product:id,old_source,old_id'])
            ->where('work_order_id', $workOrder->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get());
    }

    /** Totale Costo Discenti: the learner costs. */
    public function learnerCosts(): float
    {
        return $this->total($this->learnerCostRows());
    }

    /** TOTALE COSTI: every cost but the partner commissions. */
    public function totalCosts(): float
    {
        return $this->total($this->costs->reject(fn (WorkOrderCost $cost): bool => $this->isCommission($cost)));
    }

    /**
     * The other costs one by one: employees first, zero amounts skipped.
     *
     * @return list<array{title: string, note: string, amount: float}>
     */
    public function otherCostLines(): array
    {
        return $this->costs
            ->reject(fn (WorkOrderCost $cost): bool => $this->isCommission($cost) || $this->isLearnerCost($cost))
            ->sortBy(fn (WorkOrderCost $cost): int => $cost->product?->old_source === self::EMPLOYEE_SOURCE ? 0 : 1)
            ->filter(fn (WorkOrderCost $cost): bool => (float) $cost->net_amount > 0)
            ->map(fn (WorkOrderCost $cost): array => [
                'title' => (string) $cost->product?->name,
                'note' => $cost->product?->old_source === self::EMPLOYEE_SOURCE ? '' : (string) $cost->additional_description,
                'amount' => (float) $cost->net_amount,
            ])
            ->values()
            ->all();
    }

    /**
     * The learner cost ("ODA" of the legacy) of each supplier registry: the first one, with its date.
     *
     * @return array<int, array{id: int, date: string|null}>
     */
    public function learnerOrdersBySupplier(): array
    {
        $orders = [];

        foreach ($this->learnerCostRows()->sortBy('id') as $cost) {
            if ($cost->supplier_id !== null && ! isset($orders[$cost->supplier_id])) {
                $orders[$cost->supplier_id] = ['id' => $cost->id, 'date' => $cost->incurred_on?->toDateString()];
            }
        }

        return $orders;
    }

    /**
     * @return Collection<int, WorkOrderCost>
     */
    private function learnerCostRows(): Collection
    {
        return $this->costs->filter(fn (WorkOrderCost $cost): bool => $this->isLearnerCost($cost));
    }

    private function isLearnerCost(WorkOrderCost $cost): bool
    {
        return StatementProduct::is($cost->product, 'learner_cost_product')
            && StatementProduct::is($cost->quoteLine?->product, 'learner_revenue_product');
    }

    private function isCommission(WorkOrderCost $cost): bool
    {
        return StatementProduct::is($cost->product, 'partner_commission_product');
    }

    /**
     * @param  Collection<int, WorkOrderCost>  $costs
     */
    private function total(Collection $costs): float
    {
        return $costs->sum(fn (WorkOrderCost $cost): int => (int) round((float) $cost->net_amount * 100)) / 100;
    }
}
