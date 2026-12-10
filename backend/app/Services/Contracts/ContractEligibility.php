<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use App\Enums\QuoteLineType;
use App\Enums\WorkflowStatusGroup;
use App\Models\OpportunityProductLine;
use App\Models\Quote;
use App\Models\QuoteLine;
use Illuminate\Contracts\Database\Eloquent\Builder;

/**
 * THE RULE (spec 0091, user directive 2026-09-01): a product-category branch
 * flagged `generates_contract = false` is not sold under a contract, so an
 * offer of that branch closing positively opens NO `contracts` row — the deal
 * never appears in the Contratti module.
 *
 * Read from the categories the OPPORTUNITY covers (D-2), the same source
 * OpportunityQuoteLimit interrogates, not from the products of the offer
 * lines: an offer with no lines still resolves the card's coverage. The flag
 * is root-owned but DENORMALISED onto every category row
 * (ContractGenerationInheritance), so this is one existence query — no
 * ancestor walk, no query per product line.
 *
 * MOST RESTRICTIVE WINS (D-3): a single covered category with the flag off is
 * enough to withhold the contract, mirroring how spec 0077 D-10 resolves the
 * management mode of a card whose lines sit on different roots.
 *
 * Only ever consulted when a contract would be CREATED. Turning the flag off
 * never touches a contract that already exists (D-4, spec 0072 D-3): the rule
 * gates the birth of a contract, it never deletes history.
 *
 * Spec 0442, D-1: an offer with no product (no REVENUE line) opens no contract
 * either; it is born when the first product arrives (ContractLifecycleManager).
 */
final class ContractEligibility
{
    /**
     * Whether the positive close of $quote may open a contract: it has at
     * least one product and no category covered by its opportunity carries
     * the flag off.
     */
    public function allowsContract(Quote $quote): bool
    {
        return $this->hasProduct($quote) && $this->categoriesAllowContract($quote);
    }

    /**
     * Spec 0442, D-4: a won offer with no contract that only misses a product,
     * read off the relations the offer detail already loads.
     */
    public function awaitsProduct(Quote $quote): bool
    {
        return $quote->quoteWorkflowStatus?->group === WorkflowStatusGroup::ClosedWon
            && $quote->contract === null
            && $quote->offerLines->isEmpty()
            && $this->categoriesAllowContract($quote);
    }

    private function hasProduct(Quote $quote): bool
    {
        return QuoteLine::query()
            ->where('quote_id', $quote->id)
            ->where('line_type', QuoteLineType::Revenue)
            ->exists();
    }

    private function categoriesAllowContract(Quote $quote): bool
    {
        return ! OpportunityProductLine::query()
            ->where('opportunity_id', $quote->opportunity_id)
            ->whereHas(
                'productCategory',
                static fn (Builder $query) => $query->where('generates_contract', false),
            )
            ->exists();
    }
}
