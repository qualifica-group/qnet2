<?php

use App\Enums\AiService;
use App\Enums\AiTurnErrorCode;
use App\Models\AiDirectModelPrice;
use App\Services\AiAssistant\Agent\AgentModelException;
use App\Services\AiAssistant\Agent\DirectLinkPricing;
use App\Services\AiAssistant\Costs\AiDirectCostCalculator;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Spec 0456, story 36: the prices of a direct service price the reservation and the cost of every call.

function direct_pricing(): DirectLinkPricing
{
    return new DirectLinkPricing(AiService::Anthropic, new AiDirectCostCalculator);
}

it('reserves with the dearest input rate and the dearest output rate, per token', function () {
    AiDirectModelPrice::query()->create(['service' => AiService::Anthropic, 'model_id' => 'm', 'input_usd_per_million' => '3', 'output_usd_per_million' => '15', 'cache_read_usd_per_million' => '0.3', 'cache_write_usd_per_million' => '3.75', 'reasoning_usd_per_million' => '20']);

    $ceiling = direct_pricing()->ceiling('m');

    expect((float) $ceiling->promptUsdPerToken)->toBe(0.00000375)
        ->and((float) $ceiling->completionUsdPerToken)->toBe(0.00002);
});

it('costs the call with the cache prices of the model and flags a call that reports no tokens', function () {
    AiDirectModelPrice::query()->create(['service' => AiService::Anthropic, 'model_id' => 'm', 'input_usd_per_million' => '3', 'output_usd_per_million' => '15', 'cache_read_usd_per_million' => '0.3']);
    $pricing = direct_pricing();

    // 100 plain input at 3, 1000 read from the cache at 0.3, 50 output at 15, per million
    $known = $pricing->usage('m', null, new NormalizedTokenUsage(1100, 50, 1000));
    $unknown = $pricing->usage('m', null, new NormalizedTokenUsage);

    expect((float) $known->costUsd)->toBe(0.00135)
        ->and($unknown->costUsd)->toBeNull();
});

it('refuses a model with no saved price', function () {
    try {
        direct_pricing()->ceiling('none');
        $this->fail('The call should have been refused.');
    } catch (AgentModelException $e) {
        expect($e->errorCode)->toBe(AiTurnErrorCode::ModelPriceMissing);
    }
});
