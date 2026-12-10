<?php

use App\Enums\WorkflowStatusGroup;
use App\Models\Contract;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\QuoteWorkflow;
use App\Models\QuoteWorkflowStatus;
use App\Models\Source;
use App\Models\User;
use App\Services\Contracts\ContractStatusResolver;
use Database\Seeders\ToConvokeWithoutContractSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

/**
 * Spec 0457: a positive close (`closed_won`) with `creates_contract = false`
 * keeps the offer won but opens no contract, so the offer is not frozen
 * (spec 0404 part E) and its operators keep moving its status.
 */
uses(RefreshDatabase::class);

if (! function_exists('contractCreatingStatusActor')) {
    /**
     * A quotes editor WITHOUT `quotes.updateContracted`: the actor a frozen offer refuses.
     */
    function contractCreatingStatusActor(): User
    {
        $user = User::factory()->create();

        foreach (['viewAny', 'view', 'create', 'update', 'viewAll'] as $ability) {
            $user->givePermissionTo(Permission::findOrCreate("quotes.{$ability}", 'web'));
        }

        return $user;
    }
}

if (! function_exists('contractCreatingStatusQuote')) {
    /**
     * An offer with one product, created through the API in $status.
     */
    function contractCreatingStatusQuote(QuoteWorkflowStatus $status): int
    {
        return test()->postJson('/api/quotes', [
            'title' => 'Offerta',
            'opportunity_id' => Opportunity::factory()->create()->id,
            'quote_workflow_status_id' => $status->id,
            'offer_lines' => [
                ['product_id' => contractLifecycleRevenueProduct()->id, 'quantity' => 1, 'unit_price' => 10],
            ],
        ])->assertCreated()->json('data.id');
    }
}

beforeEach(function () {
    $this->open = QuoteWorkflowStatus::factory()->global()->create(['group' => WorkflowStatusGroup::Open]);
    $this->wonWithContract = QuoteWorkflowStatus::whereNull('quote_workflow_id')->where('system_key', 'closed_won')->sole();
    $this->wonWithoutContract = QuoteWorkflowStatus::factory()->global()->create([
        'name' => 'Da convocare',
        'group' => WorkflowStatusGroup::ClosedWon,
        'creates_contract' => false,
    ]);
    $this->pending = QuoteWorkflowStatus::factory()->global()->create(['group' => WorkflowStatusGroup::Pending]);
    Sanctum::actingAs(contractCreatingStatusActor());
});

it('opens no contract when the offer enters a positive close without contract, and the status keeps moving', function () {
    $quoteId = contractCreatingStatusQuote($this->open);

    $this->patchJson("/api/quotes/{$quoteId}", ['quote_workflow_status_id' => $this->wonWithoutContract->id])->assertOk();

    expect(Contract::where('quote_id', $quoteId)->exists())->toBeFalse()
        ->and(Quote::find($quoteId)->accepted_at)->not->toBeNull();

    // Not frozen: an actor without `quotes.updateContracted` moves it on.
    $this->patchJson("/api/quotes/{$quoteId}", ['quote_workflow_status_id' => $this->pending->id])->assertOk();

    expect(Quote::find($quoteId)->quote_workflow_status_id)->toBe($this->pending->id);
});

it('opens the contract when the offer moves on to a positive close that creates it', function () {
    $quoteId = contractCreatingStatusQuote($this->wonWithoutContract);

    expect(Contract::where('quote_id', $quoteId)->exists())->toBeFalse();

    $this->patchJson("/api/quotes/{$quoteId}", ['quote_workflow_status_id' => $this->wonWithContract->id])->assertOk();

    expect(Contract::where('quote_id', $quoteId)->exists())->toBeTrue();
});

it('withdraws the untouched contract when the offer moves to a positive close without contract', function () {
    $quoteId = contractCreatingStatusQuote($this->wonWithContract);
    expect(Contract::where('quote_id', $quoteId)->exists())->toBeTrue();

    $editor = contractCreatingStatusActor();
    $editor->givePermissionTo(Permission::findOrCreate('quotes.updateContracted', 'web'));
    Sanctum::actingAs($editor);
    $this->patchJson("/api/quotes/{$quoteId}", [
        ...contractedEditConfirmed(),
        'quote_workflow_status_id' => $this->wonWithoutContract->id,
    ])->assertOk();

    expect(Contract::where('quote_id', $quoteId)->exists())->toBeFalse();
});

it('a status built without the flag opens the contract as before', function () {
    $status = new QuoteWorkflowStatus(['group' => WorkflowStatusGroup::ClosedWon]);

    expect($status->opensContract())->toBeTrue()
        ->and($this->wonWithoutContract->opensContract())->toBeFalse()
        ->and($this->pending->opensContract())->toBeFalse();
});

it('the configurator saves the flag and returns it', function () {
    $actor = User::factory()->create();
    $actor->givePermissionTo(Permission::findOrCreate('quote-workflows.create', 'web'));
    Sanctum::actingAs($actor);

    $this->postJson('/api/quote-workflows', [
        'name' => 'Orientamento',
        'criteria' => [['field' => 'source_id', 'value_id' => Source::factory()->create()->id]],
        'statuses' => [
            ['name' => 'Da convocare', 'color' => null, 'group' => 'closed_won', 'creates_contract' => false],
            ['name' => 'Convocato', 'color' => null, 'group' => 'pending'],
        ],
    ])->assertCreated()
        ->assertJsonPath('data.statuses.1.name', 'Da convocare')
        ->assertJsonPath('data.statuses.1.creates_contract', false)
        ->assertJsonPath('data.statuses.2.creates_contract', true);

    $this->postJson('/api/quote-workflows', [
        'name' => 'Invalid',
        'criteria' => [['field' => 'source_id', 'value_id' => Source::factory()->create()->id]],
        'statuses' => [['name' => 'X', 'color' => null, 'group' => 'closed_won', 'creates_contract' => 'maybe']],
    ])->assertUnprocessable()->assertJsonValidationErrors('statuses.0.creates_contract');
});

it('the one-shot seeder flags "Da convocare" and removes only the untouched contracts of its offers', function () {
    $workflow = QuoteWorkflow::factory()->create(['name' => 'Orientamento specialistico']);
    $toConvoke = QuoteWorkflowStatus::factory()->create([
        'quote_workflow_id' => $workflow->id,
        'name' => 'Da convocare',
        'group' => WorkflowStatusGroup::ClosedWon,
    ]);
    $otherWorkflowToConvoke = QuoteWorkflowStatus::factory()->global()->create([
        'name' => 'Da convocare',
        'group' => WorkflowStatusGroup::ClosedWon,
    ]);

    $untouched = Quote::factory()->create(['quote_workflow_status_id' => $toConvoke->id]);
    $workedOn = Quote::factory()->create(['quote_workflow_status_id' => $toConvoke->id]);
    $elsewhere = Quote::factory()->create(['quote_workflow_status_id' => $this->wonWithContract->id]);

    $birthStatusId = app(ContractStatusResolver::class)->defaultActiveId();

    foreach ([$untouched, $workedOn, $elsewhere] as $quote) {
        QuoteLine::factory()->for($quote)->create();
        Contract::factory()->create(['quote_id' => $quote->id, 'contract_status_id' => $birthStatusId]);
    }
    Contract::where('quote_id', $workedOn->id)->update(['validated_at' => now()]);

    $this->seed(ToConvokeWithoutContractSeeder::class);
    $this->seed(ToConvokeWithoutContractSeeder::class);

    expect($toConvoke->fresh()->creates_contract)->toBeFalse()
        ->and($otherWorkflowToConvoke->fresh()->creates_contract)->toBeTrue()
        ->and(Contract::where('quote_id', $untouched->id)->exists())->toBeFalse()
        ->and(Contract::where('quote_id', $workedOn->id)->exists())->toBeTrue()
        ->and(Contract::where('quote_id', $elsewhere->id)->exists())->toBeTrue();
});
