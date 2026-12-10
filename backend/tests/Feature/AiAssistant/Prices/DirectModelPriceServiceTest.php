<?php

use App\Enums\AiService;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function fakeOpenRouterModels(): void
{
    Cache::flush();
    Http::fake([
        '*/models' => Http::response(['data' => [
            ['id' => 'anthropic/claude-sonnet-4.5', 'pricing' => ['prompt' => '0.000003', 'completion' => '0.000015', 'input_cache_read' => '0.0000003', 'input_cache_write' => '0.00000375']],
            ['id' => 'openai/gpt-5', 'pricing' => ['prompt' => '0.00000125', 'completion' => '0.00001', 'input_cache_read' => '0.000000125', 'internal_reasoning' => '0.00001']],
            ['id' => 'openai/free-model', 'pricing' => ['prompt' => '0', 'completion' => '0']],
            ['id' => 'openai/variable', 'pricing' => ['prompt' => '-1', 'completion' => '-1']],
        ]]),
    ]);
}

it('prefills the prices per million from the public OpenRouter catalog when the id matches', function () {
    fakeOpenRouterModels();
    $prices = app(DirectModelPriceService::class)->prefill(AiService::OpenAi, 'gpt-5');

    expect($prices->toArray())->toBe(['input' => '1.25', 'output' => '10', 'cache_read' => '0.125', 'cache_write' => null, 'reasoning' => '10']);
});

it('matches an Anthropic id written with dashes against the dotted OpenRouter id', function () {
    fakeOpenRouterModels();
    $prices = app(DirectModelPriceService::class)->prefill(AiService::Anthropic, 'claude-sonnet-4-5');

    expect($prices->toArray())->toMatchArray(['input' => '3', 'output' => '15', 'cache_read' => '0.3', 'cache_write' => '3.75']);
});

it('prefills nothing for an unknown id, a variable price or another service', function () {
    fakeOpenRouterModels();
    $service = app(DirectModelPriceService::class);

    expect($service->prefill(AiService::OpenAi, 'gpt-unknown'))->toBeNull()
        ->and($service->prefill(AiService::OpenAi, 'variable'))->toBeNull()
        ->and($service->prefill(AiService::Anthropic, 'gpt-5'))->toBeNull()
        ->and($service->prefill(AiService::OpenRouter, 'gpt-5'))->toBeNull();
});

it('prefills nothing when the catalog cannot be read', function () {
    Cache::flush();
    Http::fake(['*/models' => Http::response('', 500)]);

    expect(app(DirectModelPriceService::class)->prefill(AiService::OpenAi, 'gpt-5'))->toBeNull();
});

it('saves and replaces the prices of a service without touching the other one', function () {
    $service = app(DirectModelPriceService::class);
    $service->save(AiService::OpenAi, [['model_id' => 'gpt-5', 'prices' => ['input' => '1.25', 'output' => '10', 'cache_read' => '0.125', 'cache_write' => null, 'reasoning' => null]]]);
    $service->save(AiService::Anthropic, [['model_id' => 'claude-x', 'prices' => ['input' => '3', 'output' => '15', 'cache_read' => null, 'cache_write' => null, 'reasoning' => null]]]);

    $service->save(AiService::OpenAi, [['model_id' => 'gpt-6', 'prices' => ['input' => '2', 'output' => '8', 'cache_read' => null, 'cache_write' => null, 'reasoning' => null]]]);

    expect(array_column($service->forService(AiService::OpenAi), 'model_id'))->toBe(['gpt-6'])
        ->and($service->forService(AiService::OpenAi)[0])->toBe(['service' => 'openai', 'model_id' => 'gpt-6', 'prices' => ['input' => '2', 'output' => '8', 'cache_read' => null, 'cache_write' => null, 'reasoning' => null]])
        ->and(array_column($service->forService(AiService::Anthropic), 'model_id'))->toBe(['claude-x']);
});

it('requires input and output and rejects negative or non numeric prices', function (array $prices) {
    app(DirectModelPriceService::class)->save(AiService::OpenAi, [['model_id' => 'gpt-5', 'prices' => $prices]]);
})->with([
    'missing input' => [['input' => null, 'output' => '10']],
    'missing output' => [['input' => '1', 'output' => '']],
    'negative' => [['input' => '-1', 'output' => '10']],
    'not a number' => [['input' => 'abc', 'output' => '10']],
    'more than six decimals' => [['input' => '0.0000001', 'output' => '10']],
    'over the stored maximum' => [['input' => '1', 'output' => '100000000']],
    'negative cache' => [['input' => '1', 'output' => '10', 'cache_read' => '-0.1']],
])->throws(ValidationException::class);

it('refuses OpenRouter, which has no saved prices', function () {
    app(DirectModelPriceService::class)->save(AiService::OpenRouter, []);
})->throws(InvalidArgumentException::class);

it('reports the models of a service that still have no saved price', function () {
    $service = app(DirectModelPriceService::class);
    $service->save(AiService::OpenAi, [['model_id' => 'gpt-5', 'prices' => ['input' => '1', 'output' => '2']]]);

    expect($service->unpriced(AiService::OpenAi, ['gpt-5', 'gpt-6']))->toBe(['gpt-6'])
        ->and($service->unpriced(AiService::OpenRouter, ['any/model']))->toBe([]);
});
