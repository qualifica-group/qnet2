<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\WorkflowStatusGroup;
use App\Models\Contract;
use App\Services\Contracts\ContractLifecycleManager;
use App\Services\Contracts\ContractUntouchedCheck;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One-off cleanup for spec 0442, D-5 (user decision 2026-12-01): before the
 * rule a won offer opened its contract even with no product. The contracts of
 * such offers that nobody worked on (ContractUntouchedCheck) are deleted with
 * the lifecycle's own deletion (`contract.removed_without_product` on the offer); they are born
 * again when the first product is added. A worked-on contract stays. Idempotent.
 */
class RemoveContractsWithoutProduct extends Command
{
    protected $signature = 'contracts:remove-without-product {--dry-run : Report what would be removed without writing}';

    protected $description = 'Delete the untouched contracts of won offers that have no product';

    private const int CHUNK_SIZE = 200;

    public function handle(ContractUntouchedCheck $untouchedCheck, ContractLifecycleManager $lifecycleManager): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $removed = 0;
        $kept = 0;

        $this->candidates()->chunkById(self::CHUNK_SIZE, function (Collection $contracts) use ($untouchedCheck, $lifecycleManager, $dryRun, &$removed, &$kept): void {
            foreach ($contracts as $contract) {
                if (! $untouchedCheck->isUntouched($contract)) {
                    $kept++;

                    continue;
                }

                $this->line(sprintf('  contract #%d, offer %s', $contract->id, $contract->quote->code ?? '#'.$contract->quote_id));

                if (! $dryRun) {
                    DB::transaction(static fn () => $lifecycleManager->deleteContract(
                        $contract->quote,
                        $contract,
                        ContractLifecycleManager::CONTRACT_REMOVED_WITHOUT_PRODUCT_EVENT,
                    ));
                }

                $removed++;
            }
        });

        $this->info(sprintf(
            '%d contract(s) %s, %d worked-on contract(s) kept.',
            $removed,
            $dryRun ? 'would be removed' : 'removed',
            $kept,
        ));

        return self::SUCCESS;
    }

    /** @return Builder<Contract> */
    private function candidates(): Builder
    {
        return Contract::query()
            ->whereHas('quote.quoteWorkflowStatus', static fn (Builder $status) => $status->where('group', WorkflowStatusGroup::ClosedWon->value))
            ->whereDoesntHave('quote.offerLines')
            ->with('quote');
    }
}
