<?php

use App\Enums\AiService;
use App\Enums\AiTurnErrorCode;
use App\Services\AiAssistant\Agent\AgentModelException;
use App\Services\AiAssistant\Agent\DirectLinkPricing;
use App\Services\AiAssistant\Costs\AiDirectCostCalculator;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

// Ticket 04, phase A: the price of a direct model is the one of `<service>/<id>` in the public OpenRouter catalog.

function automatic_prices_catalog(): void
{
    Cache::flush();
    Http::fake([
        '*/models' => Http::response(['data' => [
            ['id' => 'anthropic/claude-sonnet-4.5', 'canonical_slug' => 'anthropic/claude-4.5-sonnet-20250929', 'pricing' => ['prompt' => '0.000003', 'completion' => '0.000015', 'input_cache_read' => '0.0000003', 'input_cache_write' => '0.00000375']],
            ['id' => 'openai/gpt-5', 'pricing' => ['prompt' => '0.00000125', 'completion' => '0.00001']],
            ['id' => 'openai/gpt-4o', 'canonical_slug' => 'openai/gpt-4o-2024-05-13', 'pricing' => ['prompt' => '0.0000025', 'completion' => '0.00001']],
            ['id' => 'openai/variable', 'pricing' => ['prompt' => '-1', 'completion' => '-1']],
        ]]),
    ]);
}

it('prices a direct model with the OpenRouter price of the same model', function () {
    automatic_prices_catalog();
    $prices = app(DirectModelPriceService::class)->priceOf(AiService::OpenAi, 'gpt-5');

    expect($prices?->toArray())->toBe(['input' => '1.25', 'output' => '10', 'cache_read' => null, 'cache_write' => null, 'reasoning' => null]);
});

it('matches dots and dashes, and a dated snapshot of the model', function (string $modelId) {
    automatic_prices_catalog();
    $prices = app(DirectModelPriceService::class)->priceOf(AiService::Anthropic, $modelId);

    expect($prices?->toArray())->toMatchArray(['input' => '3', 'output' => '15', 'cache_write' => '3.75']);
})->with(['dashes' => 'claude-sonnet-4-5', 'dots' => 'claude-sonnet-4.5', 'dated snapshot' => 'claude-sonnet-4-5-20250929']);

it('has no price for a model OpenRouter does not list, a variable price or a model of another service', function () {
    automatic_prices_catalog();
    $service = app(DirectModelPriceService::class);

    expect($service->priceOf(AiService::OpenAi, 'gpt-unknown'))->toBeNull()
        ->and($service->priceOf(AiService::OpenAi, 'variable'))->toBeNull()
        ->and($service->priceOf(AiService::Anthropic, 'gpt-5'))->toBeNull()
        ->and($service->priceOf(AiService::OpenRouter, 'gpt-5'))->toBeNull()
        ->and($service->unavailable(AiService::OpenAi, ['gpt-5', 'gpt-unknown', 'gpt-4o-2024-05-13']))->toBe(['gpt-unknown']);
});

it('never marks an OpenRouter model as without price', function () {
    automatic_prices_catalog();

    expect(app(DirectModelPriceService::class)->unavailable(AiService::OpenRouter, ['any/model']))->toBe([]);
});

it('reads the catalog once and keeps it in cache', function () {
    automatic_prices_catalog();
    $service = app(DirectModelPriceService::class);
    $service->priceOf(AiService::OpenAi, 'gpt-5');
    $service->priceOf(AiService::OpenAi, 'gpt-4o');

    Http::assertSentCount(1);
});

it('keeps pricing from the cache when OpenRouter cannot be reached', function () {
    automatic_prices_catalog();
    app(DirectModelPriceService::class)->priceOf(AiService::OpenAi, 'gpt-5');
    Http::fake(['*/models' => Http::response('', 500)]);

    expect(app(DirectModelPriceService::class)->priceOf(AiService::OpenAi, 'gpt-5')?->input)->toBe('1.25');
    Http::assertNothingSent();
});

it('has no price when OpenRouter cannot be reached and nothing is cached', function () {
    Cache::flush();
    Http::fake(['*/models' => Http::response('', 500)]);
    $service = app(DirectModelPriceService::class);

    expect($service->priceOf(AiService::OpenAi, 'gpt-5'))->toBeNull()
        ->and($service->unavailable(AiService::OpenAi, ['gpt-5']))->toBe(['gpt-5']);
});

describe('cost of a direct call', function () {
    function automatic_pricing(): DirectLinkPricing
    {
        return new DirectLinkPricing(AiService::Anthropic, new AiDirectCostCalculator, app(DirectModelPriceService::class));
    }

    it('costs the call and the reservation with the OpenRouter price', function () {
        automatic_prices_catalog();
        $pricing = automatic_pricing();

        // 100 plain input at 3, 1000 from the cache at 0.3, 50 output at 15, per million
        $usage = $pricing->usage('claude-sonnet-4-5', null, new NormalizedTokenUsage(1100, 50, 1000));

        expect((float) $usage->costUsd)->toBe(0.00135)
            ->and((float) $pricing->ceiling('claude-sonnet-4-5')->promptUsdPerToken)->toBe(0.00000375);
    });

    it('fails with the missing price error when OpenRouter has no price', function () {
        automatic_prices_catalog();

        try {
            automatic_pricing()->ceiling('claude-nobody');
            $this->fail('The call should have been refused.');
        } catch (AgentModelException $e) {
            expect($e->errorCode)->toBe(AiTurnErrorCode::ModelPriceMissing);
        }
    });
});
