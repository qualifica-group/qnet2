<?php

use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Costs\AiDirectCostCalculator;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;

// Seam: tokens times the configured prices (dollars per million), for the services that do not report a cost.
function direct_cost(NormalizedTokenUsage $usage, ModelPrices $prices): ?string
{
    return (new AiDirectCostCalculator)->cost($usage, $prices);
}

it('prices input and output tokens per million', function () {
    // 1,000,000 x $3 + 500,000 x $15 = $3 + $7.5
    expect(direct_cost(new NormalizedTokenUsage(1_000_000, 500_000), new ModelPrices(input: '3', output: '15')))->toBe('10.500000000000');
});

it('prices cache reads and writes at their own price and the rest of the input at the input price', function () {
    // 200,000 input of which 100,000 read and 50,000 written: 50,000 x $3 + 100,000 x $0.30 + 50,000 x $3.75 = 0.15 + 0.03 + 0.1875
    $usage = new NormalizedTokenUsage(inputTokens: 200_000, outputTokens: 0, cacheReadTokens: 100_000, cacheWriteTokens: 50_000);

    expect(direct_cost($usage, new ModelPrices(input: '3', output: '15', cacheRead: '0.30', cacheWrite: '3.75')))->toBe('0.367500000000');
});

it('prices reasoning tokens at the reasoning price and the rest of the output at the output price', function () {
    // 100,000 output of which 40,000 reasoning: 60,000 x $10 + 40,000 x $20 = 0.6 + 0.8
    $usage = new NormalizedTokenUsage(inputTokens: 0, outputTokens: 100_000, reasoningTokens: 40_000);

    expect(direct_cost($usage, new ModelPrices(input: '1', output: '10', reasoning: '20')))->toBe('1.400000000000');
});

it('falls back to the input price for the cache and to the output price for reasoning when the service states none', function () {
    $usage = new NormalizedTokenUsage(inputTokens: 100_000, outputTokens: 100_000, cacheReadTokens: 100_000, reasoningTokens: 100_000);

    // all input at $2 + all output at $4
    expect(direct_cost($usage, new ModelPrices(input: '2', output: '4')))->toBe('0.600000000000');
});

it('has no cost when the input or the output price is missing', function (ModelPrices $prices) {
    expect(direct_cost(new NormalizedTokenUsage(10, 10), $prices))->toBeNull();
})->with([
    'no input price' => [new ModelPrices(output: '15')],
    'no output price' => [new ModelPrices(input: '3')],
]);

it('never counts a negative amount of plain input when the cache figures exceed the input', function () {
    $usage = new NormalizedTokenUsage(inputTokens: 100_000, outputTokens: 0, cacheReadTokens: 150_000);

    expect(direct_cost($usage, new ModelPrices(input: '3', output: '15', cacheRead: '1')))->toBe('0.150000000000');
});

it('costs nothing for a call that used no tokens', function () {
    expect(direct_cost(new NormalizedTokenUsage, new ModelPrices(input: '3', output: '15')))->toBe('0.000000000000');
});
