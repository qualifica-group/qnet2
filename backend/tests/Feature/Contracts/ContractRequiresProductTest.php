<?php

declare(strict_types=1);

use App\DataObjects\Quotes\UpdateQuoteData;
use App\Enums\WorkflowStatusGroup;
use App\Models\Contract;
use App\Models\Opportunity;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteWorkflowStatus;
use App\Models\User;
use App\Services\Contracts\ContractLifecycleManager;
use App\Services\Contracts\ContractStatusResolver;
use App\Services\QuoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

/**
 * Spec 0442: a won offer without products opens no contract until its first
 * product arrives, and an offer under contract keeps at least one product.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actor = quoteScopedUserWith(['create', 'update', 'view', 'viewAll', 'updateContracted']);
    Sanctum::actingAs($this->actor);
    $this->openStatus = QuoteWorkflowStatus::factory()->global()->create(['group' => WorkflowStatusGroup::Open]);
    $this->wonStatus = QuoteWorkflowStatus::whereNull('quote_workflow_id')->where('system_key', 'closed_won')->sole();
    $this->product = contractLifecycleRevenueProduct();
});

/** An open offer created through the endpoint, then emptied of its products like an offer born in Gestione Richieste. */
function contractRequiresProductLinelessQuote(Product $product, QuoteWorkflowStatus $status, User $actor): Quote
{
    $quoteId = test()->postJson('/api/quotes', [
        'title' => 'Offerta',
        'opportunity_id' => Opportunity::factory()->create()->id,
        'quote_workflow_status_id' => $status->id,
        'offer_lines' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10]],
    ])->assertCreated()->json('data.id');
    $quote = Quote::findOrFail($quoteId);
    $quote->offerLines()->delete();

    return $quote;
}

/** @return array<string, mixed> */
function contractRequiresProductLinePayload(Product $product): array
{
    return [...contractedEditConfirmed(), 'offer_lines' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10]]];
}

it('AC-001: an offer without products moved to won opens no contract', function () {
    $quote = contractRequiresProductLinelessQuote($this->product, $this->openStatus, $this->actor);

    $this->patchJson("/api/quotes/{$quote->id}", [...contractedEditConfirmed(), 'quote_workflow_status_id' => $this->wonStatus->id])
        ->assertOk();

    expect($quote->fresh()->quote_workflow_status_id)->toBe($this->wonStatus->id)
        ->and(Contract::where('quote_id', $quote->id)->exists())->toBeFalse();
});

it('AC-002: the first product added to a won offer opens its contract', function () {
    $quote = contractRequiresProductLinelessQuote($this->product, $this->openStatus, $this->actor);
    $this->patchJson("/api/quotes/{$quote->id}", [...contractedEditConfirmed(), 'quote_workflow_status_id' => $this->wonStatus->id])
        ->assertOk();

    $this->patchJson("/api/quotes/{$quote->id}", contractRequiresProductLinePayload($this->product))->assertOk();

    $contract = Contract::where('quote_id', $quote->id)->first();

    expect($contract)->not->toBeNull()
        ->and($contract->accepted_at->toDateString())->toBe(now()->toDateString())
        ->and(Activity::where('subject_type', 'contract')->where('subject_id', $contract->id)
            ->where('event', 'contract.created')->exists())->toBeTrue();
});

it('AC-003: a won offer that already had products and no contract gets none on a later save', function () {
    $quoteId = $this->postJson('/api/quotes', [
        'title' => 'Offerta',
        'opportunity_id' => Opportunity::factory()->create()->id,
        'quote_workflow_status_id' => $this->openStatus->id,
        'offer_lines' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 10]],
    ])->assertCreated()->json('data.id');
    // A historic won offer: status written quietly, no contract.
    Quote::whereKey($quoteId)->update(['quote_workflow_status_id' => $this->wonStatus->id]);

    $this->patchJson("/api/quotes/{$quoteId}", contractRequiresProductLinePayload($this->product))->assertOk();

    expect(Contract::where('quote_id', $quoteId)->exists())->toBeFalse();
});

it('AC-004: an offer under contract cannot lose its last product', function () {
    $quoteId = $this->postJson('/api/quotes', [
        'title' => 'Offerta',
        'opportunity_id' => Opportunity::factory()->create()->id,
        'quote_workflow_status_id' => $this->wonStatus->id,
        'offer_lines' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 10]],
    ])->assertCreated()->json('data.id');
    $quote = Quote::findOrFail($quoteId);
    expect(Contract::where('quote_id', $quoteId)->exists())->toBeTrue();

    // The Gestione Richieste channel, which sends an empty set to the shared writer.
    $write = fn () => app(QuoteService::class)->update($quote, UpdateQuoteData::fromValidated(['offer_lines' => []]), $this->actor);

    expect($write)->toThrow(ValidationException::class, __('quotes.contract_requires_product'))
        ->and($quote->offerLines()->count())->toBe(1);
});

it('AC-005: flags the won offer whose contract waits for a product', function () {
    $quote = contractRequiresProductLinelessQuote($this->product, $this->openStatus, $this->actor);

    $this->getJson("/api/quotes/{$quote->id}")->assertOk()->assertJsonPath('data.contract_awaits_product', false);

    $this->patchJson("/api/quotes/{$quote->id}", [...contractedEditConfirmed(), 'quote_workflow_status_id' => $this->wonStatus->id])
        ->assertOk()
        ->assertJsonPath('data.contract_awaits_product', true);

    $this->patchJson("/api/quotes/{$quote->id}", contractRequiresProductLinePayload($this->product))
        ->assertOk()
        ->assertJsonPath('data.contract_awaits_product', false);
});

it('AC-006: the cleanup removes the untouched contracts of won offers without products only', function () {
    $quote = contractRequiresProductLinelessQuote($this->product, $this->openStatus, $this->actor);
    Quote::whereKey($quote->id)->update(['quote_workflow_status_id' => $this->wonStatus->id]);
    $birthStatusId = app(ContractStatusResolver::class)->defaultActiveId();
    $untouched = Contract::factory()->create(['quote_id' => $quote->id, 'contract_status_id' => $birthStatusId]);

    $workedOnQuote = contractRequiresProductLinelessQuote($this->product, $this->openStatus, $this->actor);
    Quote::whereKey($workedOnQuote->id)->update(['quote_workflow_status_id' => $this->wonStatus->id]);
    $workedOn = Contract::factory()->create([
        'quote_id' => $workedOnQuote->id,
        'contract_status_id' => $birthStatusId,
        'payment_notes' => 'Bonifico',
    ]);

    $withProductId = $this->postJson('/api/quotes', [
        'title' => 'Offerta',
        'opportunity_id' => Opportunity::factory()->create()->id,
        'quote_workflow_status_id' => $this->wonStatus->id,
        'offer_lines' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 10]],
    ])->assertCreated()->json('data.id');

    $this->artisan('contracts:remove-without-product', ['--dry-run' => true])
        ->expectsOutputToContain('1 contract(s) would be removed, 1 worked-on contract(s) kept.')
        ->assertSuccessful();
    expect(Contract::find($untouched->id))->not->toBeNull();

    $this->artisan('contracts:remove-without-product')
        ->expectsOutputToContain('1 contract(s) removed, 1 worked-on contract(s) kept.')
        ->assertSuccessful();

    expect(Contract::find($untouched->id))->toBeNull()
        ->and(Contract::find($workedOn->id))->not->toBeNull()
        ->and(Contract::where('quote_id', $withProductId)->exists())->toBeTrue()
        ->and(Activity::where('subject_type', 'quote')->where('subject_id', $quote->id)
            ->where('event', ContractLifecycleManager::CONTRACT_REMOVED_WITHOUT_PRODUCT_EVENT)->exists())->toBeTrue();
});
