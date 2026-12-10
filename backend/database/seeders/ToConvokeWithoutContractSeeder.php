<?php

namespace Database\Seeders;

use App\Enums\WorkflowStatusGroup;
use App\Models\Contract;
use App\Models\QuoteWorkflowStatus;
use App\Services\Contracts\ContractLifecycleManager;
use App\Services\Contracts\ContractUntouchedCheck;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One-shot (spec 0457, user request 2026-12-10):
 * `php artisan db:seed --class=ToConvokeWithoutContractSeeder --force`.
 *
 * "Da convocare" of the "Orientamento specialistico" workflow is a positive
 * close whose work goes on (Convocato, Presa in carico...), but entering it
 * opened the contract, freezing the offer for its operators (spec 0404 part E).
 * The status gets `creates_contract = false`, then the contract of every offer
 * sitting in a positive close that no longer opens one is deleted when nobody
 * has worked on it (ContractUntouchedCheck, `contract.removed` on the offer,
 * the same rule as leaving a won status). A worked-on contract is kept and
 * counted. Re-running it changes nothing.
 */
class ToConvokeWithoutContractSeeder extends Seeder
{
    private const string WORKFLOW_NAME = 'Orientamento specialistico';

    private const string STATUS_NAME = 'Da convocare';

    public function run(ContractUntouchedCheck $untouchedCheck, ContractLifecycleManager $lifecycleManager): void
    {
        // Step 1: the status stops opening the contract.
        $flagged = QuoteWorkflowStatus::query()
            ->where('name', self::STATUS_NAME)
            ->where('group', WorkflowStatusGroup::ClosedWon->value)
            ->whereHas('workflow', static fn (Builder $workflow) => $workflow->where('name', self::WORKFLOW_NAME))
            ->update(['creates_contract' => false]);

        // Step 2: the contracts of offers sitting in such a status.
        $removed = 0;
        $kept = 0;

        foreach ($this->contractsWithoutContractStatus() as $contract) {
            if (! $untouchedCheck->isUntouched($contract)) {
                $kept++;

                continue;
            }

            DB::transaction(static fn () => $lifecycleManager->deleteContract($contract->quote, $contract));
            $removed++;
        }

        $this->command?->info(sprintf(
            '%d status(es) flagged, %d untouched contract(s) removed, %d worked-on contract(s) kept.',
            $flagged,
            $removed,
            $kept,
        ));
    }

    /** @return iterable<int, Contract> */
    private function contractsWithoutContractStatus(): iterable
    {
        return Contract::query()
            ->whereHas('quote.quoteWorkflowStatus', static fn (Builder $status) => $status
                ->where('group', WorkflowStatusGroup::ClosedWon->value)
                ->where('creates_contract', false))
            ->with('quote')
            ->lazyById();
    }
}
