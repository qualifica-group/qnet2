<?php

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\OpenAi\OpenAiModelCatalog;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/../Anthropic/AnthropicTestHelpers.php';

// Judge round 3 (areas C1, C2): an OpenRouter outage must not slow the direct catalogs, and a variant must not give its price to the model.

function outage_public_catalog(array $rows): void
{
    Cache::flush();
    config()->set('ai-assistant.openrouter.base_url', 'https://openrouter.test/api/v1');
    config()->set('ai-assistant.settings.models_cache_seconds', 300);
    Http::swap(new Factory);
    Http::fake(['openrouter.test/*' => Http::response(['data' => $rows])]);
}

function outage_openrouter_requests(): int
{
    return Http::recorded(fn (Request $request) => str_contains($request->url(), 'openrouter.test'))->count();
}

it('lists the Anthropic models with no price and asks the public catalog once when it is down', function () {
    Cache::flush();
    config()->set('ai-assistant.openrouter.base_url', 'https://openrouter.test/api/v1');
    config()->set('ai-assistant.settings.models_cache_seconds', 300);
    Http::swap(new Factory);
    Http::fake([
        'anthropic.test/*' => Http::response(['data' => array_map(fn (string $id) => anthropic_model($id, 'Claude '.$id, 'opus', anthropic_caps()), ['m1', 'm2', 'm3', 'm4']), 'has_more' => false]),
        'openrouter.test/*' => Http::response([], 503),
    ]);

    $models = anthropic_catalog()->models();

    expect($models)->toHaveCount(4)
        ->and(collect($models)->every(fn ($model) => $model->prices->input === null))->toBeTrue()
        ->and(outage_openrouter_requests())->toBe(1);
});

it('lists the OpenAI models with no price, asks the price list once and does not cache the outage', function () {
    Cache::flush();
    config()->set('ai-assistant.openrouter.base_url', 'https://openrouter.test/api/v1');
    config()->set('ai-assistant.settings.models_cache_seconds', 300);
    Http::swap(new Factory);
    $own = fn () => ['openai.test/v1/models' => Http::response(['data' => array_map(fn (string $id) => ['id' => $id, 'created' => 1700000000], ['gpt-6-a', 'gpt-6-b', 'gpt-6-c'])])];
    $router = ['id' => 'openai/gpt-6-a', 'canonical_slug' => 'openai/gpt-6-a', 'name' => 'A', 'created' => 1700000000, 'context_length' => 1000, 'architecture' => ['input_modalities' => ['text'], 'output_modalities' => ['text']], 'supported_parameters' => ['tools'], 'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002']];
    $keys = new class implements ApiKeySource
    {
        public function keyFor(AiService $service): ?string
        {
            return 'sk-fake-outage-key-1234';
        }
    };
    $catalog = fn () => new OpenAiModelCatalog($keys, 'https://openai.test/v1', app(DirectModelPriceService::class));

    // The filtered list answers, the price list fails: the models come without prices and are not cached
    Http::fake($own() + ['openrouter.test/*' => Http::sequence()->push(['data' => [$router]])->push([], 503)]);
    $first = $catalog()->models();
    expect($first)->toHaveCount(3)->and($first[0]->prices->input)->toBeNull()
        ->and(outage_openrouter_requests())->toBe(2);

    // OpenRouter is back and the short outage window is over: the next request shows the prices
    $this->travel(config('ai-assistant.settings.public_prices_failure_seconds') + 1)->seconds();
    Http::swap(new Factory);
    Http::fake($own() + ['openrouter.test/*' => Http::response(['data' => [$router]])]);
    $second = collect($catalog()->models())->firstWhere('id', 'gpt-6-a');
    expect($second->prices->input)->toBe('1');
});

it('takes the price of the dated model, not of its alias, and never of a variant', function () {
    outage_public_catalog([
        ['id' => 'openai/gpt-4o:batch', 'canonical_slug' => 'openai/gpt-4o', 'pricing' => ['prompt' => '0.00000125', 'completion' => '0.000005']],
        ['id' => 'openai/gpt-4o', 'canonical_slug' => 'openai/gpt-4o', 'pricing' => ['prompt' => '0.0000025', 'completion' => '0.00001']],
        ['id' => 'openai/gpt-4o-2024-05-13', 'canonical_slug' => 'openai/gpt-4o-2024-05-13', 'pricing' => ['prompt' => '0.000005', 'completion' => '0.000015']],
        ['id' => 'anthropic/claude-sonnet-4.5', 'canonical_slug' => 'anthropic/claude-4.5-sonnet-20250929', 'pricing' => ['prompt' => '0.000003', 'completion' => '0.000015']],
    ]);
    $service = app(DirectModelPriceService::class);

    expect($service->priceOf(AiService::OpenAi, 'gpt-4o')?->input)->toBe('2.5')
        ->and($service->priceOf(AiService::OpenAi, 'gpt-4o-2024-05-13')?->input)->toBe('5')
        ->and($service->priceOf(AiService::OpenAi, 'gpt-4o:batch'))->toBeNull();
});

it('finds the price again with the same instance once OpenRouter is back and the outage window is over', function () {
    Cache::flush();
    config()->set('ai-assistant.openrouter.base_url', 'https://openrouter.test/api/v1');
    config()->set('ai-assistant.settings.models_cache_seconds', 300);
    config()->set('ai-assistant.settings.public_prices_failure_seconds', 60);
    Http::swap(new Factory);
    Http::fake(['openrouter.test/*' => Http::sequence()->push([], 503)->push(['data' => [['id' => 'openai/gpt-5', 'pricing' => ['prompt' => '0.00000125', 'completion' => '0.00001']]]])]);
    // A long-lived instance, like the one a queue worker keeps
    $service = app(DirectModelPriceService::class);

    expect($service->priceOf(AiService::OpenAi, 'gpt-5'))->toBeNull()
        ->and($service->priceOf(AiService::OpenAi, 'gpt-5'))->toBeNull()
        ->and(outage_openrouter_requests())->toBe(1);

    $this->travel(61)->seconds();

    expect($service->priceOf(AiService::OpenAi, 'gpt-5')?->input)->toBe('1.25');
});
