<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Contract;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\Task;
use App\Models\WorkOrder;
use App\Services\Contracts\ContractLifecycleManager;
use App\Services\Opportunities\OpportunityNameWriter;
use App\Services\OpportunityService;
use App\Services\Quotes\QuoteManagerWriter;
use App\Services\Quotes\QuoteTitleWriter;
use App\Services\WorkOrderService;
use App\Support\ManagerPositions;
use App\Support\PositionalPivotSync;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/**
 * One-shot (user request 2026-12-16):
 * `php artisan db:seed --class=RequestTransferRevertSeeder --force`.
 *
 * Puts offers 33134, 33133 and 33116 back as they were before one operator
 * (ACTOR_ID) worked on them on 2026-12-16, read from the activity log: she
 * moved each one from the person's registry to "Regione Campania_APL_PAL"
 * (a new opportunity), then changed its fields and team and, for two of
 * them, moved it to "Da convocare", which opened a contract, a commessa and
 * its tasks. For each offer:
 *  1. the tasks, commessa and contract born from her work are deleted;
 *  2. the offer goes back onto the person's own opportunity;
 *  3. its fields, title and team, and the team of that opportunity, get
 *     their values from before her edits;
 *  4. the opportunity the transfer created is deleted.
 * An offer no longer on that opportunity, whose commessa has accounting
 * documents (33116: proforma 13134 issued by the accounting office), or whose
 * contract, commessa or tasks someone else touched, is skipped. Re-running it changes nothing.
 */
class RequestTransferRevertSeeder extends Seeder
{
    private const int ACTOR_ID = 145;

    private const string REVERTED_EVENT = 'transfer.reverted';

    /**
     * Per offer: the person's opportunity, the one the transfer created, the
     * team and the offer fields before the edits.
     *
     * @var array<int, array{origin: int, transferred: int, managers: list<int|null>, fields: array<string, int|null>, automatic_title: bool}>
     */
    private const array OFFERS = [
        33134 => [
            'origin' => 35152,
            'transferred' => 35160,
            'managers' => [null, 21],
            'fields' => ['quote_workflow_status_id' => 536, 'supervisor_id' => null, 'company_id' => null, 'company_site_id' => null],
            'automatic_title' => false,
        ],
        33133 => [
            'origin' => 35149,
            'transferred' => 35158,
            'managers' => [null, 22],
            'fields' => ['quote_workflow_status_id' => 536, 'commercial_id' => null, 'company_id' => null, 'company_site_id' => null, 'layout_id' => 1, 'payment_method_id' => null],
            'automatic_title' => true,
        ],
        33116 => [
            'origin' => 35131,
            'transferred' => 35157,
            'managers' => [null, 20],
            'fields' => ['quote_workflow_status_id' => 354, 'commercial_id' => null, 'company_id' => null, 'company_site_id' => null, 'layout_id' => 1, 'payment_method_id' => null],
            'automatic_title' => true,
        ],
    ];

    public function __construct(
        private readonly ContractLifecycleManager $contracts,
        private readonly WorkOrderService $workOrders,
        private readonly OpportunityService $opportunities,
        private readonly QuoteManagerWriter $managerWriter,
        private readonly QuoteTitleWriter $titleWriter,
        private readonly OpportunityNameWriter $nameWriter,
    ) {}

    public function run(): void
    {
        $reverted = 0;

        foreach (self::OFFERS as $quoteId => $offer) {
            $outcome = $this->revert($quoteId, $offer);
            $reverted += $outcome === 'reverted' ? 1 : 0;
            $this->command?->line(sprintf('Q%d: %s', $quoteId, $outcome));
        }

        $this->command?->info(sprintf('%d of %d offer(s) reverted.', $reverted, count(self::OFFERS)));
    }

    /**
     * @param  array{origin: int, transferred: int, managers: list<int|null>, fields: array<string, int|null>, automatic_title: bool}  $offer
     */
    private function revert(int $quoteId, array $offer): string
    {
        $quote = Quote::query()->find($quoteId);
        $origin = Opportunity::query()->find($offer['origin']);

        if ($quote === null || $origin === null || $quote->opportunity_id !== $offer['transferred']) {
            return 'skipped, already reverted or moved meanwhile';
        }

        $workOrders = WorkOrder::query()->where('quote_id', $quoteId)->get();
        $tasks = Task::query()->whereIn('work_order_id', $workOrders->modelKeys())->get();
        $contract = Contract::query()->where('quote_id', $quoteId)->first();

        if ($workOrders->contains(static fn (WorkOrder $workOrder): bool => $workOrder->hasAccountingDocuments())) {
            return 'skipped, its commessa has accounting documents (e.g. an issued proforma)';
        }

        if ($this->touchedByOthers($contract, $workOrders, $tasks)) {
            return 'skipped, its contract, commessa or tasks were worked on by someone else';
        }

        DB::transaction(function () use ($quote, $origin, $offer, $workOrders, $tasks, $contract): void {
            // Step 1: what her "Da convocare" opened.
            $this->deleteTasks($tasks);
            $workOrders->each(fn (WorkOrder $workOrder) => $this->workOrders->delete($workOrder));

            if ($contract !== null) {
                $this->contracts->deleteContract($quote, $contract);
            }

            // Step 2: back onto the person's opportunity, unlogged as the transfer was.
            $quote->disableLogging();
            $quote->forceFill(['opportunity_id' => $origin->id])->save();
            $quote->enableLogging();
            $quote->unsetRelation('opportunity');

            // Step 3: fields, title and team as before her edits.
            $quote->forceFill($offer['fields'])->save();

            if ($offer['automatic_title']) {
                $this->titleWriter->write($quote, null);
            }

            PositionalPivotSync::sync($origin->managers(), ManagerPositions::syncMap($offer['managers']));
            $this->managerWriter->sync($quote, $offer['managers'], false);

            // Step 4: the opportunity the transfer created, now empty.
            $this->opportunities->delete(Opportunity::query()->findOrFail($offer['transferred']));
            $this->nameWriter->recalculate($origin->id);

            activity($quote->getTable())
                ->performedOn($quote)
                ->event(self::REVERTED_EVENT)
                ->withProperties(['opportunity_id' => $origin->id, 'deleted_opportunity_id' => $offer['transferred'], 'contract_id' => $contract?->id, 'work_order_ids' => $workOrders->modelKeys()])
                ->log('Offer put back as it was before the registry transfer');
        });

        return 'reverted';
    }

    /**
     * @param  Collection<int, WorkOrder>  $workOrders
     * @param  Collection<int, Task>  $tasks
     */
    private function touchedByOthers(?Contract $contract, Collection $workOrders, Collection $tasks): bool
    {
        if ($tasks->contains(static fn (Task $task): bool => $task->completion_date !== null)) {
            return true;
        }

        $subjects = collect([[$contract?->getMorphClass(), $contract === null ? [] : [$contract->id]]])
            ->push([(new WorkOrder)->getMorphClass(), $workOrders->modelKeys()])
            ->push([(new Task)->getMorphClass(), $tasks->modelKeys()])
            ->filter(static fn (array $subject): bool => $subject[1] !== []);

        return $subjects->contains(static fn (array $subject): bool => Activity::query()
            ->where('subject_type', $subject[0])
            ->whereIn('subject_id', $subject[1])
            ->whereNotNull('causer_id')
            ->where('causer_id', '!=', self::ACTOR_ID)
            ->exists());
    }

    /**
     * Children first: `parent_task_id` restricts the delete of a parent.
     *
     * @param  Collection<int, Task>  $tasks
     */
    private function deleteTasks(Collection $tasks): void
    {
        $remaining = $tasks->keyBy('id');

        while ($remaining->isNotEmpty()) {
            $parentIds = $remaining->pluck('parent_task_id')->filter()->all();
            $leaves = $remaining->reject(static fn (Task $task): bool => in_array($task->id, $parentIds, true));
            $leaves->each(static fn (Task $task) => $task->delete());
            $remaining = $remaining->except($leaves->modelKeys());
        }
    }
}
