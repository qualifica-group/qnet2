<?php

use App\Enums\AiService;
use App\Models\AiCostEntry;
use App\Models\AiCostReservation;
use App\Models\AiTurn;
use App\Services\AiAssistant\Agent\AgentRun;
use App\Services\AiAssistant\Agent\DirectLinkPricing;
use App\Services\AiAssistant\Agent\MeteredLinkClient;
use App\Services\AiAssistant\Catalog\ModelCatalog;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Costs\AiDirectCostCalculator;
use App\Services\AiAssistant\Costs\AiSpendLedger;
use App\Services\AiAssistant\Model\AiModelClient;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

// Giudice giro 2, A1-1, A1-2, A1-6: one link of the chain inside the ledger, on a direct service with saved prices.

/** @param  ?int  $modelMax  max output tokens of the catalog entry; null = the catalog has no entry */
function link_client(AiModelClient $inner, ?int $modelMax = null): array
{
    Cache::flush();
    aiapi_price_direct_model(AiService::Anthropic, 'claude-x');
    $catalog = Mockery::mock(ModelCatalog::class);
    $catalog->shouldReceive('find')->andReturn($modelMax === null ? null : new ModelDescriptor('claude-x', 'X', 'Anthropic', null, 100000, $modelMax, [ModelInput::Text], [], null, false, true, new ModelPrices(null, null, null, null, null)));
    $run = new AgentRun(AiTurn::factory()->create());
    $settings = new AiEffectiveSettings(true, 'claude-x', [], null, null, service: AiService::Anthropic);

    return [new MeteredLinkClient($inner, $run, $settings, $catalog, app(AiSpendLedger::class), new DirectLinkPricing(AiService::Anthropic, new AiDirectCostCalculator, app(DirectModelPriceService::class))), $run];
}

function link_request(int $maxOutputTokens = 4096): ModelRequest
{
    return new ModelRequest('claude-x', 'system', [], [], $maxOutputTokens, 120, 10);
}

/** An inner client that answers with `$usage`, or fails with `$failure`, and keeps the requests it got. */
function link_inner(?NormalizedTokenUsage $usage = null, ?ModelCallException $failure = null): object
{
    return new class($usage, $failure) implements AiModelClient
    {
        /** @var list<ModelRequest> */
        public array $requests = [];

        public function __construct(private ?NormalizedTokenUsage $usage, private ?ModelCallException $failure) {}

        public function service(): AiService
        {
            return AiService::Anthropic;
        }

        public function complete(ModelRequest $request, ?callable $onText = null): ModelResponse
        {
            $this->requests[] = $request;
            if ($this->failure !== null) {
                throw $this->failure;
            }

            return new ModelResponse('ok', [], 'stop', $this->usage ?? new NormalizedTokenUsage, model: $request->modelId);
        }
    };
}

it('settles a broken stream at the reservation, not at the partial counters of the first event', function () {
    // Anthropic declares the input tokens in message_start and the output ones almost at zero until the end
    $inner = link_inner(failure: new ModelCallException(ModelFailureKind::Outage, responseStarted: true, usage: new NormalizedTokenUsage(2000, 1), brokenStream: true));
    [$client, $run] = link_client($inner);

    expect(fn () => $client->complete(link_request()))->toThrow(ModelCallException::class);

    $entry = AiCostEntry::query()->sole();
    expect($entry->cost_usd)->toBe($entry->reserved_usd)
        ->and($entry->signal)->toBe(AiSpendLedger::SIGNAL_COST_MISSING)
        ->and($run->costUsd)->toBe($entry->cost_usd)
        ->and(AiCostReservation::query()->count())->toBe(0);
});

it('keeps the declared cost of a failure that is not a broken stream', function () {
    $inner = link_inner(failure: new ModelCallException(ModelFailureKind::Outage, responseStarted: true, usage: new NormalizedTokenUsage(2000, 100)));
    [$client] = link_client($inner);

    expect(fn () => $client->complete(link_request()))->toThrow(ModelCallException::class);

    // 2000 input at $3 and 100 output at $15, per million
    expect((float) AiCostEntry::query()->sole()->cost_usd)->toBe(0.0075);
});

it('sends the output maximum the reservation was priced with', function () {
    $inner = link_inner(new NormalizedTokenUsage(10, 5));
    [$client] = link_client($inner, modelMax: 2048);

    $client->complete(link_request(4096));

    // reserved for 2048 tokens: asking for more would let the call cost above its reservation
    expect($inner->requests[0]->maxOutputTokens)->toBe(2048);
});

it('keeps the turn maximum when the catalog does not know the model', function () {
    $inner = link_inner(new NormalizedTokenUsage(10, 5));
    [$client] = link_client($inner);

    $client->complete(link_request(4096));

    expect($inner->requests[0]->maxOutputTokens)->toBe(4096);
});

it('adds to the turn the cost the ledger charged when the call reports no tokens', function () {
    [$client, $run] = link_client(link_inner(new NormalizedTokenUsage));

    $client->complete(link_request());

    $entry = AiCostEntry::query()->sole();
    expect($entry->signal)->toBe(AiSpendLedger::SIGNAL_COST_MISSING)
        ->and($run->costUsd)->toBe($entry->cost_usd)
        ->and((float) $run->costUsd)->toBeGreaterThan(0.0);
});
