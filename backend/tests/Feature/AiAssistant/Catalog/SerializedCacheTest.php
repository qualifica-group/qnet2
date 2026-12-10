<?php

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\OpenRouterUsageSnapshot;
use App\Services\AiAssistant\Catalog\OpenRouterUsageStats;
use App\Services\AiAssistant\OpenAi\OpenAiModelCatalog;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use App\Services\AiAssistant\Settings\OpenRouterCatalog;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

// D1: the real stores (database, redis) serialize, and `cache.serializable_classes` is false, so an object
// put in the cache comes back as __PHP_Incomplete_Class. The default test store keeps the object as is
// and hides it: these tests use a store that serializes like the database one.

const SC_KEY = 'sk-fake-serialized-cache-key-1234';

function sc_serializing_store(): void
{
    config()->set('cache.stores.serialized', ['driver' => 'array', 'serialize' => true]);
    config()->set('cache.default', 'serialized');
    config()->set('cache.serializable_classes', false);
    config()->set('ai-assistant.settings.models_cache_seconds', 300);
    config()->set('ai-assistant.openrouter.base_url', 'https://openrouter.test/api/v1');
    Cache::flush();
}

function sc_keys(): ApiKeySource
{
    return new class implements ApiKeySource
    {
        public function keyFor(AiService $service): ?string
        {
            return SC_KEY;
        }
    };
}

function sc_router_model(string $id): array
{
    return [
        'id' => $id,
        'canonical_slug' => $id,
        'name' => 'Vendor: '.$id,
        'created' => 1794938432,
        'context_length' => 100000,
        'architecture' => ['input_modalities' => ['text', 'image'], 'output_modalities' => ['text']],
        'pricing' => ['prompt' => '0.000008', 'completion' => '0.00004', 'input_cache_read' => '0.0000004'],
        'top_provider' => ['max_completion_tokens' => 4000],
        'supported_parameters' => ['tools', 'reasoning'],
        'reasoning' => ['mandatory' => false, 'supported_efforts' => ['high', 'low'], 'default_effort' => 'low'],
    ];
}

it('serves the OpenRouter model list from a serializing cache as descriptors, twice', function () {
    sc_serializing_store();
    Http::swap(new Factory);
    Http::fake(['openrouter.test/api/v1/models*' => Http::response(['data' => [sc_router_model('vendor/model-a')]])]);
    $catalog = new OpenRouterCatalog(sc_keys());

    $first = $catalog->models();
    $second = $catalog->models();

    expect($second)->toHaveCount(1)->and($second[0])->toBeInstanceOf(ModelDescriptor::class)->and($second)->toEqual($first);
    expect($catalog->find('vendor/model-a'))->toEqual($first[0]);
    Http::assertSentCount(1);
});

it('serves the OpenAI model list from a serializing cache as descriptors, twice', function () {
    sc_serializing_store();
    Http::swap(new Factory);
    Http::fake([
        'openai.test/v1/models' => Http::response(['data' => [['id' => 'gpt-9', 'created' => 1700000000]]]),
        'openrouter.test/api/v1/models*' => Http::response(['data' => [sc_router_model('openai/gpt-9')]]),
    ]);
    $catalog = new OpenAiModelCatalog(sc_keys(), 'https://openai.test/v1', app(DirectModelPriceService::class));

    $first = $catalog->models();
    $second = $catalog->models();

    expect($first)->toHaveCount(1)->and($second[0])->toBeInstanceOf(ModelDescriptor::class)->and($second)->toEqual($first);
});

it('serves the OpenRouter usage figures from a serializing cache as a snapshot, twice', function () {
    sc_serializing_store();
    Http::swap(new Factory);
    Http::fake([
        '*/models*' => Http::response(['data' => [['id' => 'vendor/model-a', 'canonical_slug' => 'vendor/model-a']]]),
        '*/datasets/rankings-daily*' => Http::response(['data' => [['date' => '2026-12-09', 'model_permaslug' => 'vendor/model-a', 'total_tokens' => '70']], 'meta' => ['as_of' => '2026-12-10T02:00:00.000Z']]),
    ]);
    $stats = new OpenRouterUsageStats(sc_keys());

    $first = $stats->get();
    $second = $stats->get();

    expect($second)->toBeInstanceOf(OpenRouterUsageSnapshot::class)->and($second)->toEqual($first)->and($second->toolUsage7d)->toBe(['vendor/model-a' => 70]);
    Http::assertSentCount(2);
});
