<?php

declare(strict_types=1);

namespace App\Services\WorkOrders;

use App\Enums\QuoteLineType;
use App\Migrations\Support\CostProductCatalogue;
use App\Models\QuoteLine;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The offer's budget of a commessa (spec 0190 D-1): the COST lines of its
 * source offer(s) (all of them on a multi-offer commessa, spec 0267 D-10)
 * allocated to one of ITS revenue lines, plus the generic ones, in the
 * offer's order. Shared by the cost overview and the sync from the offer
 * (spec 0436 D-1). A generic line of a migrated offer with a legacy cost
 * product is left out (D-7): the legacy showed a commessa only the costs of
 * its services, so that cost was never one of a commessa there.
 */
final class WorkOrderBudgetLines
{
    private const array LEGACY_COST_SOURCES = [CostProductCatalogue::EXPENSE_REPORTS, CostProductCatalogue::EMPLOYEE_LEVELS];

    /**
     * @param  array<int, string>  $relations  eager loads of the budget lines
     * @return Collection<int, QuoteLine>
     */
    public function for(WorkOrder $workOrder, array $relations = []): Collection
    {
        $revenueIds = $workOrder->quoteLines()->pluck('quote_lines.id')->map(static fn (mixed $id): int => (int) $id)->all();

        return QuoteLine::query()
            ->whereIn('quote_id', $workOrder->isMultiQuote() ? $workOrder->sourceQuoteIds() : [$workOrder->quote_id])
            ->where('line_type', QuoteLineType::Cost)
            ->where(static fn (Builder $query) => $query
                ->whereIn('offer_line_id', $revenueIds)
                ->orWhere(static fn (Builder $generic) => $generic
                    ->whereNull('offer_line_id')
                    ->whereNot(static fn (Builder $legacy) => $legacy
                        ->whereHas('quote', static fn (Builder $quote) => $quote->whereNotNull('old_id'))
                        ->whereHas('product', static fn (Builder $product) => $product->whereIn('old_source', self::LEGACY_COST_SOURCES)))))
            ->with($relations)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
