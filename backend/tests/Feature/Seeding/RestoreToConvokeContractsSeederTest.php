<?php

use App\Enums\WorkflowStatusGroup;
use App\Models\Contract;
use App\Models\ContractStatus;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\QuoteWorkflow;
use App\Models\QuoteWorkflowStatus;
use App\Models\User;
use App\Services\Contracts\ContractLifecycleManager;
use App\Services\Contracts\ContractStatusResolver;
use Database\Seeders\RestoreToConvokeContractsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

/**
 * Spec 0457 withdrawn: the one-shot puts the offers back on "Da convocare" with
 * the contracts ToConvokeWithoutContractSeeder deleted, and opens the ones the
 * flag withheld.
 */
uses(RefreshDatabase::class);

if (! function_exists('restoreContractsQuote')) {
    function restoreContractsQuote(QuoteWorkflowStatus $status, string $acceptedAt): Quote
    {
        $quote = Quote::factory()->create(['quote_workflow_status_id' => $status->id]);
        $quote->forceFill(['accepted_at' => $acceptedAt])->saveQuietly();
        QuoteLine::factory()->for($quote)->create();

        return $quote->fresh();
    }
}

if (! function_exists('restoreContractsRemove')) {
    /** A contract born on 2026-11-28, then deleted as the seeder did (no user). */
    function restoreContractsRemove(Quote $quote, int $statusId): int
    {
        test()->travelTo('2026-11-28 10:35:00');
        $contract = Contract::factory()->create(['quote_id' => $quote->id, 'contract_status_id' => $statusId, 'accepted_at' => '2026-11-28']);
        test()->travelTo('2026-12-10 14:48:00');
        app(ContractLifecycleManager::class)->deleteContract($quote, $contract);

        return $contract->id;
    }
}

if (! function_exists('restoreContractsMoveTo')) {
    /** What a user did after the deletion: the offer moved on, quietly. */
    function restoreContractsMoveTo(Quote $quote, QuoteWorkflowStatus $status, ?string $acceptedAt): void
    {
        $quote->forceFill(['quote_workflow_status_id' => $status->id, 'accepted_at' => $acceptedAt])->saveQuietly();
    }
}

beforeEach(function () {
    $workflow = QuoteWorkflow::factory()->create(['name' => 'Orientamento specialistico']);
    $this->toConvoke = QuoteWorkflowStatus::factory()->create(['quote_workflow_id' => $workflow->id, 'name' => 'Da convocare', 'group' => WorkflowStatusGroup::ClosedWon]);
    $this->convoked = QuoteWorkflowStatus::factory()->create(['quote_workflow_id' => $workflow->id, 'name' => 'Convocato', 'group' => WorkflowStatusGroup::Pending]);
    $this->closed = QuoteWorkflowStatus::factory()->create(['quote_workflow_id' => $workflow->id, 'name' => 'Fine pratica', 'group' => WorkflowStatusGroup::ClosedWon]);
    $this->contractStatusId = ContractStatus::factory()->create()->id;
});

it('restores the deleted contract with its id, status, acceptance date and birth time, once', function () {
    $quote = restoreContractsQuote($this->toConvoke, '2026-11-28');
    $contractId = restoreContractsRemove($quote, $this->contractStatusId);
    $this->travelTo('2026-12-11 09:00:00');

    $this->seed(RestoreToConvokeContractsSeeder::class);
    $this->seed(RestoreToConvokeContractsSeeder::class);

    $contract = Contract::where('quote_id', $quote->id)->sole();

    expect($contract->id)->toBe($contractId)
        ->and($contract->contract_status_id)->toBe($this->contractStatusId)
        ->and($contract->accepted_at->toDateString())->toBe('2026-11-28')
        ->and($contract->created_at->toDateTimeString())->toBe('2026-11-28 10:35:00')
        ->and($quote->fresh()->quote_workflow_status_id)->toBe($this->toConvoke->id);
});

it('puts back on "Da convocare" an offer a user moved on, with its acceptance date', function () {
    $quote = restoreContractsQuote($this->toConvoke, '2026-11-28');
    $contractId = restoreContractsRemove($quote, $this->contractStatusId);
    restoreContractsMoveTo($quote, $this->convoked, null);
    $this->travelTo('2026-12-11 09:00:00');

    $this->seed(RestoreToConvokeContractsSeeder::class);

    $quote->refresh();

    expect($quote->quote_workflow_status_id)->toBe($this->toConvoke->id)
        ->and($quote->accepted_at->toDateString())->toBe('2026-11-28')
        ->and(Contract::where('quote_id', $quote->id)->sole()->id)->toBe($contractId)
        ->and(Activity::where('subject_id', $quote->id)->where('event', 'workflow_status.restored')->sole()->properties['old'])->toBe($this->convoked->id);
});

it('replaces an untouched contract born meanwhile, and leaves alone an offer whose new contract was worked on', function () {
    $replaced = restoreContractsQuote($this->toConvoke, '2026-11-28');
    $oldId = restoreContractsRemove($replaced, $this->contractStatusId);
    restoreContractsMoveTo($replaced, $this->closed, '2026-11-28');
    $bornMeanwhile = Contract::factory()->create(['quote_id' => $replaced->id, 'contract_status_id' => app(ContractStatusResolver::class)->defaultActiveId()]);

    $workedOn = restoreContractsQuote($this->toConvoke, '2026-11-28');
    restoreContractsRemove($workedOn, $this->contractStatusId);
    restoreContractsMoveTo($workedOn, $this->closed, '2026-11-28');
    $validated = Contract::factory()->create(['quote_id' => $workedOn->id, 'validated_at' => '2026-12-10']);
    $this->travelTo('2026-12-11 09:00:00');

    $this->seed(RestoreToConvokeContractsSeeder::class);

    expect(Contract::where('quote_id', $replaced->id)->sole()->id)->toBe($oldId)
        ->and(Contract::whereKey($bornMeanwhile->id)->exists())->toBeFalse()
        ->and($replaced->fresh()->quote_workflow_status_id)->toBe($this->toConvoke->id)
        ->and(Contract::where('quote_id', $workedOn->id)->sole()->id)->toBe($validated->id)
        ->and($workedOn->fresh()->quote_workflow_status_id)->toBe($this->closed->id);
});

it('ignores a removal made by a user', function () {
    $quote = restoreContractsQuote($this->toConvoke, '2026-11-28');
    $this->actingAs(User::factory()->create());
    restoreContractsRemove($quote, $this->contractStatusId);
    auth()->logout();
    $this->travelTo('2026-12-11 09:00:00');

    $this->seed(RestoreToConvokeContractsSeeder::class);

    expect(Contract::where('quote_id', $quote->id)->exists())->toBeFalse();
});

it('opens the contract of an offer won since the flag went live, not of an older one', function () {
    $this->travelTo('2026-12-11 09:00:00');
    $recent = restoreContractsQuote($this->closed, '2026-12-10');
    $older = restoreContractsQuote($this->closed, '2026-12-01');

    $this->seed(RestoreToConvokeContractsSeeder::class);

    expect(Contract::where('quote_id', $recent->id)->sole()->accepted_at->toDateString())->toBe('2026-12-10')
        ->and(Contract::where('quote_id', $older->id)->exists())->toBeFalse();
});
