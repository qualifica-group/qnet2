<?php

namespace Database\Seeders;

use App\Enums\WorkflowStatusGroup;
use App\Models\Contract;
use App\Models\ContractStatus;
use App\Models\Quote;
use App\Models\QuoteWorkflowStatus;
use App\Services\Contracts\ContractEligibility;
use App\Services\Contracts\ContractStatusResolver;
use App\Services\Contracts\ContractUntouchedCheck;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/**
 * One-shot (user request 2026-12-10, spec 0457 withdrawn):
 * `php artisan db:seed --class=RestoreToConvokeContractsSeeder --force`,
 * after the deploy that withdraws the "Genera il contratto" flag.
 *
 * Undoes ToConvokeWithoutContractSeeder and the hours the flag was live:
 *  1. every offer whose contract that seeder deleted (`contract.removed` with
 *     no user, written since SINCE) goes back to "Da convocare", the only
 *     status the seeder worked on, with its acceptance date, whatever status
 *     a user moved it to meanwhile (written quietly: no email, note or
 *     contract automation; `workflow_status.restored` on the offer). A contract
 *     born meanwhile (e.g. on "Fine pratica") goes away when nobody has worked
 *     on it; a worked-on one keeps the offer as it is, skipped and counted.
 *     Then the deleted contract comes back with its own id, status, acceptance
 *     date and birth time, read from the activity log;
 *  2. an offer that became won since SINCE and has no contract gets one, as
 *     the positive close would have opened it (same eligibility rules).
 * Re-running it changes nothing.
 */
class RestoreToConvokeContractsSeeder extends Seeder
{
    /** The day the flag and its seeder went live. */
    private const string SINCE = '2026-12-10 00:00:00';

    private const string REMOVED_EVENT = 'contract.removed';

    private const string RESTORED_EVENT = 'contract.restored';

    private const string REPLACED_EVENT = 'contract.removed_on_restore';

    private const string STATUS_RESTORED_EVENT = 'workflow_status.restored';

    private const string WORKFLOW_NAME = 'Orientamento specialistico';

    private const string STATUS_NAME = 'Da convocare';

    public function __construct(
        private readonly ContractStatusResolver $statusResolver,
        private readonly ContractEligibility $eligibility,
        private readonly ContractUntouchedCheck $untouchedCheck,
    ) {}

    public function run(): void
    {
        // Step 1: the contracts the seeder deleted.
        [$restored, $skipped] = $this->restoreRemovedContracts();

        // Step 2: the offers won while the flag was live.
        $created = $this->createMissingContracts();

        $this->command?->info(sprintf(
            '%d offer(s) back on "Da convocare" with their contract, %d skipped (already restored, or a contract worked on meanwhile), %d contract(s) created for offers won since %s.',
            $restored,
            $skipped,
            $created,
            substr(self::SINCE, 0, 10),
        ));
    }

    /** @return array{0: int, 1: int} restored, skipped */
    private function restoreRemovedContracts(): array
    {
        $restored = 0;
        $skipped = 0;
        $toConvoke = $this->toConvokeStatus();

        $removals = Activity::query()
            ->where('subject_type', (new Quote)->getMorphClass())
            ->where('event', self::REMOVED_EVENT)
            ->whereNull('causer_id')
            ->where('created_at', '>=', self::SINCE)
            ->orderBy('id')
            ->get();

        foreach ($removals as $removal) {
            $contractId = (int) ($removal->properties['contract_id'] ?? 0);
            $acceptedAt = $removal->properties['accepted_at'] ?? null;
            $quote = Quote::query()->find($removal->subject_id);

            if ($contractId === 0 || $quote === null || Contract::query()->whereKey($contractId)->exists()) {
                $skipped++;

                continue;
            }

            $restoredOne = DB::transaction(function () use ($quote, $toConvoke, $contractId, $acceptedAt): bool {
                if (! $this->dropContractBornMeanwhile($quote)) {
                    return false;
                }

                $this->restoreStatus($quote, $toConvoke, $acceptedAt);
                $this->recreate($quote, $contractId, $acceptedAt);

                return true;
            });

            $restoredOne ? $restored++ : $skipped++;
        }

        return [$restored, $skipped];
    }

    /** The one status ToConvokeWithoutContractSeeder worked on. */
    private function toConvokeStatus(): QuoteWorkflowStatus
    {
        return QuoteWorkflowStatus::query()
            ->where('name', self::STATUS_NAME)
            ->where('group', WorkflowStatusGroup::ClosedWon->value)
            ->whereHas('workflow', static fn (Builder $workflow) => $workflow->where('name', self::WORKFLOW_NAME))
            ->sole();
    }

    /**
     * A contract the offer got after the deletion (moved on to another won
     * status) goes away when nobody has worked on it; false keeps the offer as it is.
     */
    private function dropContractBornMeanwhile(Quote $quote): bool
    {
        $contract = Contract::query()->where('quote_id', $quote->id)->first();

        if ($contract === null) {
            return true;
        }

        if (! $this->untouchedCheck->isUntouched($contract)) {
            return false;
        }

        $contract->delete();

        activity($quote->getTable())
            ->performedOn($quote)
            ->event(self::REPLACED_EVENT)
            ->withProperties(['contract_id' => $contract->id])
            ->log('Contract born while spec 0457 was live removed');

        return true;
    }

    private function restoreStatus(Quote $quote, QuoteWorkflowStatus $toConvoke, ?string $acceptedAt): void
    {
        $previousStatusId = $quote->quote_workflow_status_id;

        // Quiet: no acceptance-date stamping, email, note or contract automation.
        $quote->forceFill([
            'quote_workflow_status_id' => $toConvoke->id,
            'accepted_at' => $acceptedAt ?? $quote->accepted_at ?? now()->toDateString(),
        ])->saveQuietly();

        if ($previousStatusId !== $toConvoke->id) {
            activity($quote->getTable())
                ->performedOn($quote)
                ->event(self::STATUS_RESTORED_EVENT)
                ->withProperties(['old' => $previousStatusId, 'new' => $toConvoke->id])
                ->log('Working status restored: spec 0457 withdrawn');
        }
    }

    private function createMissingContracts(): int
    {
        $created = 0;

        $quotes = Quote::query()
            ->whereHas('quoteWorkflowStatus', static fn (Builder $status) => $status->where('group', WorkflowStatusGroup::ClosedWon->value))
            ->whereDoesntHave('contract')
            ->where('accepted_at', '>=', substr(self::SINCE, 0, 10))
            ->get();

        foreach ($quotes as $quote) {
            if (! $this->eligibility->allowsContract($quote)) {
                continue;
            }

            DB::transaction(fn () => $this->recreate($quote, null, $quote->accepted_at?->toDateString()));
            $created++;
        }

        return $created;
    }

    /**
     * A contract as the positive close opens it; with $contractId, the deleted
     * one back with its own id, birth time and status.
     */
    private function recreate(Quote $quote, ?int $contractId, ?string $acceptedAt): void
    {
        $contract = new Contract(['contract_status_id' => $this->statusId($contractId)]);
        $contract->forceFill([
            'id' => $contractId,
            'quote_id' => $quote->id,
            'accepted_at' => $acceptedAt ?? now()->toDateString(),
        ]);

        $bornAt = $contractId === null ? null : $this->contractActivity($contractId, 'created')?->created_at;

        if ($bornAt !== null) {
            $contract->created_at = $bornAt;
        }

        $contract->save();

        activity($quote->getTable())
            ->performedOn($quote)
            ->event(self::RESTORED_EVENT)
            ->withProperties(['contract_id' => $contract->id])
            ->log('Contract restored: spec 0457 withdrawn');
    }

    /** The status the deleted contract had, if it still exists; else the one a new contract is born with. */
    private function statusId(?int $contractId): int
    {
        $statusId = $contractId === null ? null : ($this->contractActivity($contractId, 'deleted')?->properties['old']['contract_status_id'] ?? null);

        return $statusId !== null && ContractStatus::query()->whereKey($statusId)->exists()
            ? (int) $statusId
            : $this->statusResolver->defaultActiveId();
    }

    private function contractActivity(int $contractId, string $event): ?Activity
    {
        return Activity::query()
            ->where('subject_type', (new Contract)->getMorphClass())
            ->where('subject_id', $contractId)
            ->where('event', $event)
            ->latest('id')
            ->first();
    }
}
