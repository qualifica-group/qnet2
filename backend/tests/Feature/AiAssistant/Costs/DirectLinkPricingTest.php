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

// The prices of a direct service, read from the public OpenRouter catalog, price the reservation and the cost of every call.

/** The public catalog lists `anthropic/m` with these prices per token, or nothing. */
function direct_pricing_catalog(?array $pricing): void
{
    Cache::flush();
    Http::fake(['*/models' => Http::response(['data' => $pricing === null ? [] : [['id' => 'anthropic/m', 'pricing' => $pricing]]])]);
}

function direct_pricing(): DirectLinkPricing
{
    return new DirectLinkPricing(AiService::Anthropic, new AiDirectCostCalculator, app(DirectModelPriceService::class));
}

it('reserves with the dearest input rate and the dearest output rate, per token', function () {
    direct_pricing_catalog(['prompt' => '0.000003', 'completion' => '0.000015', 'input_cache_read' => '0.0000003', 'input_cache_write' => '0.00000375', 'internal_reasoning' => '0.00002']);

    $ceiling = direct_pricing()->ceiling('m');

    expect((float) $ceiling->promptUsdPerToken)->toBe(0.00000375)
        ->and((float) $ceiling->completionUsdPerToken)->toBe(0.00002);
});

it('costs the call with the cache prices of the model and flags a call that reports no tokens', function () {
    direct_pricing_catalog(['prompt' => '0.000003', 'completion' => '0.000015', 'input_cache_read' => '0.0000003']);
    $pricing = direct_pricing();

    // 100 plain input at 3, 1000 read from the cache at 0.3, 50 output at 15, per million
    $known = $pricing->usage('m', null, new NormalizedTokenUsage(1100, 50, 1000));
    $unknown = $pricing->usage('m', null, new NormalizedTokenUsage);

    expect((float) $known->costUsd)->toBe(0.00135)
        ->and($unknown->costUsd)->toBeNull();
});

it('refuses a model with no price in the catalog', function () {
    direct_pricing_catalog(null);
    try {
        direct_pricing()->ceiling('none');
        $this->fail('The call should have been refused.');
    } catch (AgentModelException $e) {
        expect($e->errorCode)->toBe(AiTurnErrorCode::ModelPriceMissing);
    }
});
