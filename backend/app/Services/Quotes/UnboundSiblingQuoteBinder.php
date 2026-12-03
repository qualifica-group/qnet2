<?php

declare(strict_types=1);

namespace App\Services\Quotes;

use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\User;

/**
 * Bug 2026-12-02 (S.m.costruzioni, OPP_31718): an UNBOUND offer (spec 0411
 * D-1, every offer born before it) reads and replaces ALL of its
 * opportunity's product lines, so once a BOUND sibling lands beside it — a
 * request attached to the open opportunity, an offer per root from Offerte —
 * the two offers show and overwrite the same lines.
 *
 * When an opportunity has bound offers, its unbound ones are bound to the one
 * root of its product lines that no bound offer holds: from then on each
 * offer reads and writes only its own root's lines. With no root left (both
 * on the same root) or several (no single owner) nothing changes.
 */
final class UnboundSiblingQuoteBinder
{
    private const string LOG_DESCRIPTION = 'Quote bound to the product category of its lines';

    public function __construct(
        private readonly QuoteRootScope $rootScope,
        private readonly QuoteWorkflowResolver $workflowResolver,
        private readonly QuoteStatusChangeLogger $statusChangeLogger,
    ) {}

    /**
     * @param  bool  $dryRun  resolve only, write nothing (the one-off command's preview)
     * @return array<int, int> quote id => the root it is (or would be) bound to
     */
    public function bind(Opportunity $opportunity, ?User $actor, bool $dryRun = false): array
    {
        // Step 1: only an opportunity mixing bound and unbound offers.
        $quotes = $opportunity->quotes()->get();
        $unbound = $quotes->whereNull('root_product_category_id');
        $boundRootIds = $quotes->pluck('root_product_category_id')->filter()->map(intval(...))->unique()->all();

        if ($unbound->isEmpty() || $boundRootIds === []) {
            return [];
        }

        // Step 2: the single root of the lines no bound offer holds.
        $rootId = $this->freeRootId($opportunity, $boundRootIds);

        if ($rootId === null) {
            return [];
        }

        // Step 3: bind each unbound offer, its working status re-resolved.
        $bound = [];

        foreach ($unbound as $quote) {
            if (! $dryRun) {
                $this->bindQuote($quote, $rootId, $actor);
            }

            $bound[$quote->id] = $rootId;
        }

        return $bound;
    }

    /**
     * @param  array<int, int>  $boundRootIds
     */
    private function freeRootId(Opportunity $opportunity, array $boundRootIds): ?int
    {
        $lineRootIds = array_keys($this->rootScope->groupByRoot(
            $opportunity->productLines()->pluck('product_category_id')->map(intval(...))->all(),
        ));
        $freeRootIds = array_values(array_diff($lineRootIds, $boundRootIds));

        return count($freeRootIds) === 1 ? $freeRootIds[0] : null;
    }

    /**
     * An offer with no revenue line is classified by its root's lines from
     * now on (QuoteClassificationSource), so its workflow may change: the
     * status follows the same targetStatus() precedence every write applies.
     */
    private function bindQuote(Quote $quote, int $rootId, ?User $actor): void
    {
        $previousStatusId = $quote->quote_workflow_status_id;
        $quote->root_product_category_id = $rootId;
        $quote->quote_workflow_status_id = $this->workflowResolver
            ->targetStatus($quote, $this->workflowResolver->resolve($quote))->id;
        $quote->save();

        activity($quote->getTable())
            ->performedOn($quote)
            ->causedBy($actor)
            ->event('updated')
            ->withProperties([
                'attributes' => ['root_product_category_id' => $rootId],
                'old' => ['root_product_category_id' => null],
            ])
            ->log(self::LOG_DESCRIPTION);

        if ($actor !== null) {
            $this->statusChangeLogger->log($quote, $previousStatusId, $actor);
        }
    }
}
