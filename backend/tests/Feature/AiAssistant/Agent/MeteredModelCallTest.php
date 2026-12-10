<?php

use App\Enums\AiService;
use App\Enums\AiTurnErrorCode;
use App\Models\AiCallAttempt;
use App\Models\AiCostEntry;
use App\Models\AiCostReservation;
use App\Models\AiTurn;
use App\Services\AiAssistant\Agent\AgentModelException;
use App\Services\AiAssistant\Agent\AgentRun;
use App\Services\AiAssistant\Agent\MeteredModelCall;
use App\Services\AiAssistant\Agent\TurnModelCall;
use App\Services\AiAssistant\Agent\TurnPrompt;
use App\Services\AiAssistant\Catalog\ModelCatalogs;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Costs\AiDirectCostCalculator;
use App\Services\AiAssistant\Costs\AiPriceCeiling;
use App\Services\AiAssistant\Costs\AiSpendLedger;
use App\Services\AiAssistant\Costs\AiSpendSubject;
use App\Services\AiAssistant\Credentials\AiServiceCredentialService;
use App\Services\AiAssistant\Fallback\ChainPosition;
use App\Services\AiAssistant\Model\AiModelClients;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use App\Services\AiAssistant\Settings\OpenRouterCatalog;
use App\Services\AiAssistant\Settings\OpenRouterCatalogUnavailableException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    aiapi_configure(openLinks: false);
    Cache::flush();
    $catalog = Mockery::mock(OpenRouterCatalog::class);
    $catalog->shouldReceive('priceCeiling')->andReturn(new AiPriceCeiling('0.000001', '0.000002', '0'));
    $catalog->shouldReceive('find')->andReturn(null);
    $this->metered = metered_call_with($catalog);
    $this->run = new AgentRun(AiTurn::factory()->create());
    $this->settings = new AiEffectiveSettings(true, 'vendor/model-y', ['zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true, 'sort' => 'throughput'], null, null);
});

// Requirement changed (spec 0458): the spent amount of the company is read from the ledger, there is no counter row.
// Spec "Costi e tetti": an unexpected failure after the call started may have been billed, so the cap holds on the reservation.
it('settles at the reservation when an unexpected error follows the first fragment', function () {
    Http::fake(['openrouter.test/*' => Http::response(aiapi_text_body(), 200, ['Content-Type' => 'text/event-stream'])]);

    expect(fn () => $this->metered->call($this->run, $this->settings, new TurnPrompt('', [NeutralMessage::user('hi')]), fn () => throw new LogicException('boom')))
        ->toThrow(AgentModelException::class);

    $entry = AiCostEntry::query()->sole();
    expect($entry->cost_usd)->toBe($entry->reserved_usd)
        ->and($entry->signal)->toBe(AiSpendLedger::SIGNAL_COST_MISSING)
        ->and(AiCostReservation::query()->count())->toBe(0)
        ->and(aic_spent(AiSpendSubject::company()))->toBe($entry->cost_usd);
});

it('frees the reservation when the model fails before any of the response arrived', function () {
    Http::fake(['openrouter.test/*' => Http::response('', 500)]);

    expect(fn () => $this->metered->call($this->run, $this->settings, new TurnPrompt('', [NeutralMessage::user('hi')]), fn () => null))
        ->toThrow(AgentModelException::class);

    expect(AiCostEntry::query()->count())->toBe(0)->and(AiCostReservation::query()->count())->toBe(0);
});

// Spec 0456, ticket 05: a refused key (401 or 403) ends the turn with a fixed text and marks the service for the settings page.
it('ends the turn with the key_rejected code and flags the service when the key is refused', function (int $status) {
    Http::fake(['openrouter.test/*' => Http::response('{"error":{"message":"bad key '.AIAPI_OPENROUTER_KEY.'"}}', $status)]);
    $credentials = app(AiServiceCredentialService::class);

    try {
        $this->metered->call($this->run, $this->settings, new TurnPrompt('', [NeutralMessage::user('hi')]), fn () => null);
        $this->fail('The call should have failed.');
    } catch (AgentModelException $e) {
        expect($e->errorCode)->toBe(AiTurnErrorCode::KeyRejected)
            ->and($e->getMessage())->not->toContain(AIAPI_OPENROUTER_KEY)
            ->and($e->errorCode->message('en'))->not->toContain(AIAPI_OPENROUTER_KEY);
    }

    expect($credentials->isRejected(AiService::OpenRouter))->toBeTrue()
        ->and($credentials->isRejected(AiService::Anthropic))->toBeFalse()
        ->and(AiCostEntry::query()->count())->toBe(0)->and(AiCostReservation::query()->count())->toBe(0);

    $credentials->apply([AiService::OpenRouter->value => 'sk-or-new-key-0000'], [], null);
    expect($credentials->isRejected(AiService::OpenRouter))->toBeFalse();
})->with([401, 403]);

// A late 401 of the old key must not flag the key saved meanwhile.
it('does not flag a key saved while the call with the old one was running', function () {
    Http::fake(['openrouter.test/*' => function () {
        app(AiServiceCredentialService::class)->apply([AiService::OpenRouter->value => 'sk-or-new-key-0000'], [], null);

        return Http::response('', 401);
    }]);

    expect(fn () => $this->metered->call($this->run, $this->settings, new TurnPrompt('', [NeutralMessage::user('hi')]), fn () => null))
        ->toThrow(AgentModelException::class);

    expect(app(AiServiceCredentialService::class)->isRejected(AiService::OpenRouter))->toBeFalse();
});

// Spec 0456, ticket 18: the reservation is priced with the highest output the turn can have, reasoning included,
// lowered to what the model itself can produce.
it('prices the reservation with the output the model can produce when that is less than the turn maximum', function () {
    // A closure: each call needs a fresh stream.
    Http::fake(['openrouter.test/*' => fn () => Http::response(aiapi_text_body(), 200, ['Content-Type' => 'text/event-stream'])]);
    $call = fn (?int $modelMax) => (function () use ($modelMax) {
        $catalog = Mockery::mock(OpenRouterCatalog::class);
        $catalog->shouldReceive('priceCeiling')->andReturn(new AiPriceCeiling('0.000001', '0.000002', '0'));
        $catalog->shouldReceive('find')->andReturn($modelMax === null ? null : reservation_model($modelMax));
        $metered = metered_call_with($catalog);
        $metered->call(new AgentRun(AiTurn::factory()->create()), $this->settings, new TurnPrompt('', [NeutralMessage::user('hi')]), fn () => null);

        return AiCostEntry::query()->latest('id')->value('reserved_usd');
    })->call($this);

    $uncapped = $call(null);
    $capped = $call(500);

    expect((float) $capped)->toBeLessThan((float) $uncapped);
});

// D2, ADR 0031 rule 1: a model OpenRouter does not list (withdrawn, no endpoint the routing allows) is a failure
// of the attempt: it is registered and the turn goes to the reserve.
it('moves to the reserve when the main model has no allowed endpoint, and registers the attempt', function () {
    $catalog = Mockery::mock(OpenRouterCatalog::class);
    $catalog->shouldReceive('priceCeiling')->andReturnUsing(fn (string $modelId) => $modelId === 'vendor/withdrawn'
        ? throw new OpenRouterCatalogUnavailableException
        : new AiPriceCeiling('0.000001', '0.000002', '0'));
    $catalog->shouldReceive('find')->andReturn(null);
    $metered = metered_call_with($catalog);
    Http::fake(['openrouter.test/*' => Http::response(aiapi_text_body(), 200, ['Content-Type' => 'text/event-stream'])]);
    $settings = new AiEffectiveSettings(true, 'vendor/withdrawn', $this->settings->routing, null, null, reserves: [new ChainPosition('vendor/reserve')]);
    $turn = AiTurn::factory()->create();

    $response = $metered->call(new AgentRun($turn), $settings, new TurnPrompt('', [NeutralMessage::user('hi')]), fn () => null);

    expect($response->text)->toBe('Ciao!')
        ->and(AiCallAttempt::query()->orderBy('id')->get(['model_id', 'outcome'])->map->only(['model_id', 'outcome'])->all())
        ->toBe([['model_id' => 'vendor/withdrawn', 'outcome' => 'outage'], ['model_id' => 'vendor/reserve', 'outcome' => 'answered']]);
});

it('ends the turn with the fixed model code when no model of the chain is available', function () {
    $catalog = Mockery::mock(OpenRouterCatalog::class);
    $catalog->shouldReceive('priceCeiling')->andThrow(new OpenRouterCatalogUnavailableException);
    $catalog->shouldReceive('find')->andReturn(null);
    $metered = metered_call_with($catalog);
    Http::fake();
    $settings = new AiEffectiveSettings(true, 'vendor/withdrawn', $this->settings->routing, null, null, reserves: [new ChainPosition('vendor/also-gone')]);

    try {
        $metered->call(new AgentRun(AiTurn::factory()->create()), $settings, new TurnPrompt('', [NeutralMessage::user('hi')]), fn () => null);
        $this->fail('The call should have failed.');
    } catch (AgentModelException $e) {
        expect($e->errorCode)->toBe(AiTurnErrorCode::ModelUnavailable);
    }

    expect(AiCallAttempt::query()->count())->toBe(2)->and(AiCostReservation::query()->count())->toBe(0);
    Http::assertNothingSent();
});

// Giudice giro 2, A2-4: the turn and the summary of its memory share the chain of a run, so one instance serves both.
it('serves the turn and its memory with one instance of the model call', function () {
    expect(app(TurnModelCall::class))->toBe(app(TurnModelCall::class));
});

function metered_call_with(OpenRouterCatalog $catalog): MeteredModelCall
{
    app()->instance(OpenRouterCatalog::class, $catalog);

    return new MeteredModelCall(app(AiModelClients::class), app(ModelCatalogs::class), app(AiSpendLedger::class), app(AiServiceCredentialService::class), app(AiDirectCostCalculator::class), app(DirectModelPriceService::class));
}

function reservation_model(int $maxOutputTokens): ModelDescriptor
{
    return new ModelDescriptor('vendor/model-y', 'Y', 'Vendor', null, 100000, $maxOutputTokens, [ModelInput::Text], [], null, false, true, new ModelPrices(null, null, null, null, null));
}
