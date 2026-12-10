<?php

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Catalog\OpenRouterProviderList;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function correctionsProviders(): OpenRouterProviderList
{
    return new OpenRouterProviderList(new class implements ApiKeySource
    {
        public function keyFor(AiService $service): ?string
        {
            return 'sk-or-fake-corrections-key';
        }
    });
}

function correctionsEndpoint(string $tag, array $extra = []): array
{
    return $extra + ['tag' => $tag, 'provider_name' => ucfirst($tag), 'supported_parameters' => ['tools'], 'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002']];
}

beforeEach(function () {
    Cache::flush();
    config(['ai-assistant.openrouter.base_url' => 'https://openrouter.test/api/v1']);
});

it('does not publish a negative price as a price per million', function () {
    Http::fake(['*/models/acme/m/endpoints' => Http::response(['data' => ['endpoints' => [
        correctionsEndpoint('router', ['pricing' => ['prompt' => '-1', 'completion' => '-1']]),
    ]]])]);

    $prices = correctionsProviders()->forModel('acme/m', false, 'allow')->providers[0]->prices;

    expect($prices->input)->toBeNull()->and($prices->output)->toBeNull();
});

it('keeps a provider out of the zero-retention list unless safety retention is explicitly false', function () {
    Http::fake([
        '*/models/acme/m/endpoints' => Http::response(['data' => ['endpoints' => [correctionsEndpoint('explicit'), correctionsEndpoint('silent')]]]),
        '*/endpoints/zdr' => Http::response(['data' => [
            ['model_id' => 'acme/m', 'tag' => 'explicit', 'safety_retention' => false],
            ['model_id' => 'acme/m', 'tag' => 'silent'],
        ]]),
    ]);

    $tags = array_map(fn ($p) => $p->tag, correctionsProviders()->forModel('acme/m', true, 'allow')->providers);

    expect($tags)->toBe(['explicit']);
});

it('reads a scalar speed figure as the median', function () {
    Http::fake(['*/models/acme/m/endpoints' => Http::response(['data' => ['endpoints' => [
        correctionsEndpoint('flat', ['latency_last_30m' => 300, 'throughput_last_30m' => '55.5']),
    ]]])]);

    $provider = correctionsProviders()->forModel('acme/m', false, 'allow')->providers[0];

    expect($provider->latencyMs)->toBe(300)->and($provider->throughputTps)->toBe(55.5);
});

it('skips an endpoint with malformed parameters and an endpoints block that is not a list', function () {
    Http::fake(['*/models/acme/m/endpoints' => Http::response(['data' => ['endpoints' => [
        correctionsEndpoint('bad', ['supported_parameters' => 'tools']),
        correctionsEndpoint('good'),
    ]]])]);

    expect(array_map(fn ($p) => $p->tag, correctionsProviders()->forModel('acme/m', false, 'allow')->providers))->toBe(['good']);

    Http::fake(['*/models/acme/n/endpoints' => Http::response(['data' => ['endpoints' => 'none']])]);

    expect(correctionsProviders()->forModel('acme/n', false, 'allow')->providers)->toBe([]);
});
