<?php

declare(strict_types=1);

namespace App\Services\Wea\OrderStudents;

use App\Models\WorkOrder;
use App\Models\WorkOrderCost;
use Illuminate\Support\Collection;
use Integrations\Formalab\Services\LearnerStatement\StatementProduct;

/**
 * The actual costs of a work order sorted into the five legacy cost tables
 * (employees, equipment, vehicles, expenses, products). qnet-2 keeps them all as
 * `work_order_costs`; the legacy table a cost came from is the `old_source` of
 * its product, and anything else counts as an expense.
 */
final class CostBreakdown
{
    public const string EMPLOYEES = 'Dipendenti';

    public const string EQUIPMENT = 'Attrezzature';

    public const string VEHICLES = 'Veicoli';

    public const string EXPENSES = 'Spese';

    public const string PRODUCTS = 'Prodotti';

    /** Legacy table (product `old_source`) => category; the order is the one of the legacy detail. */
    private const array CATEGORY_OF_SOURCE = [
        'user_levels' => self::EMPLOYEES,
        'equipment' => self::EQUIPMENT,
        'vehicles' => self::VEHICLES,
        'expense_reports' => self::EXPENSES,
        'products' => self::PRODUCTS,
    ];

    /**
     * @param  Collection<int, WorkOrderCost>  $costs  without the partner commissions
     */
    private function __construct(private readonly Collection $costs) {}

    public static function of(WorkOrder $workOrder): self
    {
        $costs = WorkOrderCost::query()
            ->with(['product:id,name,old_source,old_id', 'quoteLine.product:id,old_source,old_id'])
            ->where('work_order_id', $workOrder->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->reject(static fn (WorkOrderCost $cost): bool => StatementProduct::is($cost->product, 'partner_commission_product'));

        return new self($costs);
    }

    /** Sum of one category's costs, learner costs included (the legacy expense table holds them). */
    public function total(string $category): float
    {
        return $this->cents($this->costs->filter(fn (WorkOrderCost $cost): bool => $this->categoryOf($cost) === $category)) / 100;
    }

    /**
     * Cost by cost in the legacy order (categories, then the cost order), learner costs and zero amounts left out.
     *
     * @return list<array{categoria: string, titolo: string, importo: float, note: string}>
     */
    public function detail(): array
    {
        $lines = [];

        foreach (self::CATEGORY_OF_SOURCE as $category) {
            foreach ($this->costs as $cost) {
                if ($this->categoryOf($cost) !== $category || $this->isLearnerCost($cost) || (float) $cost->net_amount <= 0) {
                    continue;
                }

                $lines[] = [
                    'categoria' => $category,
                    'titolo' => (string) $cost->product?->name,
                    'importo' => round((float) $cost->net_amount, 2),
                    'note' => $category === self::EXPENSES ? (string) $cost->additional_description : '',
                ];
            }
        }

        return $lines;
    }

    private function categoryOf(WorkOrderCost $cost): string
    {
        return self::CATEGORY_OF_SOURCE[$cost->product?->old_source] ?? self::EXPENSES;
    }

    private function isLearnerCost(WorkOrderCost $cost): bool
    {
        return StatementProduct::is($cost->product, 'learner_cost_product')
            && StatementProduct::is($cost->quoteLine?->product, 'learner_revenue_product');
    }

    /**
     * @param  Collection<int, WorkOrderCost>  $costs
     */
    private function cents(Collection $costs): int
    {
        return $costs->sum(static fn (WorkOrderCost $cost): int => (int) round((float) $cost->net_amount * 100));
    }
}
