<?php

declare(strict_types=1);

namespace Integrations\Formalab\Services\LearnerStatement;

use App\Enums\QuoteLineType;
use App\Models\QuoteLine;
use App\Models\WorkOrder;
use Illuminate\Support\Collection;

/**
 * The revenue side of the prospetto (spec 0427 D-1), from the REVENUE lines
 * of the work order's quote: service 1326 is the "learner revenue" product.
 * The costs come from the work order's actual costs (CostFigures, D-10).
 */
final class QuoteFigures
{
    /**
     * @param  Collection<int, QuoteLine>  $lines
     */
    private function __construct(private readonly Collection $lines) {}

    public static function of(WorkOrder $workOrder): self
    {
        $lines = $workOrder->quote_id === null
            ? collect()
            : QuoteLine::query()
                ->with('product:id,old_source,old_id')
                ->where('quote_id', $workOrder->quote_id)
                ->where('line_type', QuoteLineType::Revenue->value)
                ->get();

        return new self($lines);
    }

    /** Totale ricavi formazione: the revenue lines but the learner revenue (`totaleRicavi`). */
    public function trainingRevenue(): float
    {
        return $this->lines
            ->reject(fn (QuoteLine $line): bool => StatementProduct::is($line->product, 'learner_revenue_product'))
            ->sum(fn (QuoteLine $line): float => $this->amount($line));
    }

    /** Revenue of the learner service alone, spread over the progress months (`ripartizioneRicaviServizi`). */
    public function learnerServiceRevenue(): float
    {
        return $this->lines
            ->filter(fn (QuoteLine $line): bool => StatementProduct::is($line->product, 'learner_revenue_product'))
            ->sum(fn (QuoteLine $line): float => $this->amount($line));
    }

    /** Legacy `quantity * price`. */
    private function amount(QuoteLine $line): float
    {
        return (float) $line->quantity * (float) $line->unit_price;
    }
}
