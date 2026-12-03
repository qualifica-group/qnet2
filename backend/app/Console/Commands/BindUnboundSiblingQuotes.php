<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Opportunity;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Services\Quotes\QuoteRootScope;
use App\Services\Quotes\UnboundSiblingQuoteBinder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-off repair of the opportunities that already mix bound and unbound
 * offers (bug 2026-12-02): UnboundSiblingQuoteBinder, the same rule the
 * creation paths now apply, run on each of them. Idempotent: a second run
 * finds no unbound offer beside a bound one it can bind.
 *
 * An offer row whose product sits outside the root its offer is bound to is
 * listed, never moved: which offer it belongs to is the operator's call.
 */
class BindUnboundSiblingQuotes extends Command
{
    protected $signature = 'quotes:bind-unbound-siblings {--dry-run : Report what would change without writing}';

    protected $description = 'Bind the unbound offers of the opportunities that also have bound offers to the product category of their own lines';

    public function handle(UnboundSiblingQuoteBinder $binder, QuoteRootScope $rootScope): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $boundCount = 0;

        foreach ($this->mixedOpportunities() as $opportunity) {
            $bound = DB::transaction(static fn (): array => $binder->bind($opportunity, null, $dryRun));

            foreach ($bound as $quoteId => $rootId) {
                $this->report($opportunity, $quoteId, $rootId, $rootScope);
            }

            $boundCount += count($bound);
        }

        $this->info($dryRun ? "{$boundCount} offer(s) would be bound." : "{$boundCount} offer(s) bound.");

        return self::SUCCESS;
    }

    /**
     * @return iterable<int, Opportunity>
     */
    private function mixedOpportunities(): iterable
    {
        return Opportunity::query()
            ->whereHas('quotes', static fn ($query) => $query->whereNull('root_product_category_id'))
            ->whereHas('quotes', static fn ($query) => $query->whereNotNull('root_product_category_id'))
            ->orderBy('id')
            ->lazyById();
    }

    private function report(Opportunity $opportunity, int $quoteId, int $rootId, QuoteRootScope $rootScope): void
    {
        $quote = Quote::query()->with('offerLines.product')->findOrFail($quoteId);
        $rootName = ProductCategory::query()->whereKey($rootId)->value('name');

        $this->line(sprintf('  %s (opportunity #%d) -> %s', $quote->code, $opportunity->id, $rootName));

        $outside = $quote->offerLines->filter(static fn (QuoteLine $line): bool => $line->product?->category_id !== null
            && $rootScope->rootIdOf((int) $line->product->category_id) !== $rootId);

        foreach ($outside as $line) {
            $this->warn(sprintf('    offer row "%s" is outside %s: move it to the right offer or remove it', $line->product->name, $rootName));
        }
    }
}
