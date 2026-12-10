<?php

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Catalog\OpenRouterProviderList;
use App\Services\AiAssistant\Catalog\ProviderSpeedStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

const FAKE_PROVIDER_LIST_KEY = 'sk-or-fake-provider-list-key';

function providerListWithKey(?string $key): OpenRouterProviderList
{
    return new OpenRouterProviderList(new class($key) implements ApiKeySource
    {
        public function __construct(private readonly ?string $key) {}

        public function keyFor(AiService $service): ?string
        {
            return $this->key;
        }
    });
}

function fakeEndpoint(string $tag, string $name, array $extra = []): array
{
    return $extra + [
        'tag' => $tag,
        'provider_name' => $name,
        'supported_parameters' => ['tools', 'temperature'],
        'quantization' => 'fp8',
        'uptime_last_30m' => 99.5,
        'latency_last_30m' => ['p50' => 420.4, 'p75' => 600, 'p90' => 900, 'p99' => 1500],
        'throughput_last_30m' => ['p50' => 88.5, 'p75' => 70, 'p90' => 50, 'p99' => 20],
        'pricing' => ['prompt' => '0.0000003', 'completion' => '0.0000012', 'input_cache_read' => '0.00000007', 'input_cache_write' => '0.0000004'],
    ];
}

beforeEach(function () {
    Cache::flush();
    config(['ai-assistant.openrouter.base_url' => 'https://openrouter.test/api/v1']);
});

it('lists the providers with p50 speed and sends the key', function () {
    Http::fake([
        'openrouter.test/api/v1/models/acme/model-x/endpoints' => Http::response(['data' => ['endpoints' => [
            fakeEndpoint('fast', 'Fast Inc'),
            fakeEndpoint('notools', 'No Tools', ['supported_parameters' => ['temperature']]),
        ]]]),
    ]);

    $listing = providerListWithKey(FAKE_PROVIDER_LIST_KEY)->forModel('acme/model-x', zdr: false, dataCollection: 'allow');

    expect($listing->speed)->toBe(ProviderSpeedStatus::Available)
        ->and($listing->providers)->toHaveCount(1)
        ->and($listing->providers[0]->toArray())->toBe([
            'name' => 'Fast Inc',
            'tag' => 'fast',
            'latency_ms' => 420,
            'throughput_tps' => 88.5,
            'uptime_pct' => 99.5,
            'quantization' => 'fp8',
            'zdr' => false,
            'prices' => ['input' => '0.3', 'output' => '1.2', 'cache_read' => '0.07', 'cache_write' => '0.4', 'reasoning' => null],
        ]);
    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer '.FAKE_PROVIDER_LIST_KEY));
});

it('keeps only the zero-retention providers when the criteria ask for it', function () {
    Http::fake([
        'openrouter.test/api/v1/endpoints/zdr' => Http::response(['data' => [
            ['model_id' => 'acme/model-x', 'tag' => 'fast', 'safety_retention' => false],
            ['model_id' => 'acme/model-x', 'tag' => 'safe', 'safety_retention' => true],
            ['model_id' => 'other/model', 'tag' => 'slow', 'safety_retention' => false],
        ]]),
        'openrouter.test/api/v1/models/acme/model-x/endpoints' => Http::response(['data' => ['endpoints' => [
            fakeEndpoint('fast', 'Fast Inc'), fakeEndpoint('safe', 'Safe'), fakeEndpoint('slow', 'Slow'),
        ]]]),
    ]);

    foreach ([['zdr' => true, 'dc' => 'allow'], ['zdr' => false, 'dc' => 'deny']] as $criteria) {
        Cache::flush();
        $listing = providerListWithKey(FAKE_PROVIDER_LIST_KEY)->forModel('acme/model-x', $criteria['zdr'], $criteria['dc']);

        expect(array_map(fn ($p) => $p->tag, $listing->providers))->toBe(['fast'])
            ->and($listing->providers[0]->zdr)->toBeTrue();
    }
});

it('says so without a key and sends no token', function () {
    Http::fake(['*' => Http::response(['data' => ['endpoints' => [fakeEndpoint('fast', 'Fast Inc', ['latency_last_30m' => null, 'throughput_last_30m' => null])]]])]);

    $listing = providerListWithKey(null)->forModel('acme/model-x', false, 'allow');

    expect($listing->speed)->toBe(ProviderSpeedStatus::NoKey)
        ->and($listing->providers[0]->latencyMs)->toBeNull()
        ->and($listing->providers[0]->throughputTps)->toBeNull();
    Http::assertSent(fn ($request) => ! $request->hasHeader('Authorization'));
});

it('says the speed is unavailable when a key is saved but no figure arrives', function () {
    Http::fake(['*' => Http::response(['data' => ['endpoints' => [fakeEndpoint('fast', 'Fast Inc', ['latency_last_30m' => null, 'throughput_last_30m' => null])]]])]);

    expect(providerListWithKey(FAKE_PROVIDER_LIST_KEY)->forModel('acme/model-x', false, 'allow')->speed)->toBe(ProviderSpeedStatus::Unavailable);
});

it('throws the catalog exception when OpenRouter does not answer', function () {
    Http::fake(['*' => Http::response('', 500)]);

    providerListWithKey(FAKE_PROVIDER_LIST_KEY)->forModel('acme/model-x', false, 'allow');
})->throws(ModelCatalogUnavailableException::class);

it('never lets the key leak into the exception', function () {
    Http::fake(['*' => Http::response('', 401)]);

    try {
        providerListWithKey(FAKE_PROVIDER_LIST_KEY)->forModel('acme/model-x', false, 'allow');
    } catch (ModelCatalogUnavailableException $e) {
        expect($e->getMessage())->not->toContain(FAKE_PROVIDER_LIST_KEY);
    }
});

it('names the providers the data rules take out, and not those that lack a required parameter', function () {
    Http::fake([
        'openrouter.test/api/v1/endpoints/zdr' => Http::response(['data' => [
            ['model_id' => 'acme/model-x', 'tag' => 'fast', 'safety_retention' => false],
        ]]),
        'openrouter.test/api/v1/models/acme/model-x/endpoints' => Http::response(['data' => ['endpoints' => [
            fakeEndpoint('fast', 'Fast Inc'),
            fakeEndpoint('safe', 'Safe Co'),
            fakeEndpoint('notools', 'No Tools', ['supported_parameters' => ['temperature']]),
        ]]]),
    ]);

    $listing = providerListWithKey(FAKE_PROVIDER_LIST_KEY)->forModel('acme/model-x', zdr: true, dataCollection: 'allow');

    expect($listing->toArray()['excluded'])->toBe([['tag' => 'safe', 'name' => 'Safe Co']])
        ->and(array_column($listing->toArray()['items'], 'tag'))->toBe(['fast']);
});

it('has no excluded provider when no data rule filters the list', function () {
    Http::fake(['*' => Http::response(['data' => ['endpoints' => [fakeEndpoint('fast', 'Fast Inc')]]])]);

    expect(providerListWithKey(FAKE_PROVIDER_LIST_KEY)->forModel('acme/model-x', false, 'allow')->toArray()['excluded'])->toBe([]);
});
