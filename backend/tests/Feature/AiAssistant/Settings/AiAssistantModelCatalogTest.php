<?php

use App\Models\AiServiceCredential;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

const AIC_KEY = 'sk-or-fake-catalog-key-1111';

function aic_endpoint(string $tag, array $extra = []): array
{
    return $extra + [
        'tag' => $tag,
        'provider_name' => ucfirst($tag),
        'supported_parameters' => ['tools', 'max_tokens'],
        'uptime_last_30m' => 99.5,
        'latency_last_30m' => null,
        'throughput_last_30m' => null,
        'pricing' => ['prompt' => '0.00000007', 'completion' => '0.00000014', 'input_cache_read' => '0.000000014'],
    ];
}

function aic_fake(): void
{
    Cache::flush();
    config()->set('ai-assistant.openrouter.base_url', 'https://openrouter.test/api/v1');
    AiServiceCredential::query()->updateOrCreate(['service' => 'openrouter'], ['api_key' => AIC_KEY]);

    Http::fake([
        'openrouter.test/api/v1/models/acme/text-pro/endpoints' => Http::response(['data' => ['endpoints' => [
            aic_endpoint('fast', ['latency_last_30m' => ['p50' => 312.0, 'p90' => 900.0], 'throughput_last_30m' => ['p50' => 193.5]]),
            aic_endpoint('keeps-data'),
            aic_endpoint('safety'),
            aic_endpoint('no-tools', ['supported_parameters' => ['max_tokens']]),
        ]]]),
        'openrouter.test/api/v1/endpoints/zdr' => Http::response(['data' => [
            ['model_id' => 'acme/text-pro', 'tag' => 'fast', 'safety_retention' => false],
            ['model_id' => 'acme/text-pro', 'tag' => 'safety', 'safety_retention' => true],
            ['model_id' => 'acme/text-pro', 'tag' => 'no-tools', 'safety_retention' => false],
            ['model_id' => 'other/model', 'tag' => 'keeps-data', 'safety_retention' => false],
        ]]),

    ]);
}

beforeEach(function () {
    Sanctum::actingAs(ais_super_admin());
    aic_fake();
});

it('lists providers without data retention that support tools, with speed and latency when given', function () {
    $response = $this->getJson('/api/ai-assistant/models/providers?model_id=acme/text-pro')->assertOk();

    expect($response->json('data'))->toEqual([[
        'name' => 'Fast', 'tag' => 'fast', 'zdr' => true, 'uptime_pct' => 99.5,
        'throughput_tps' => 193.5, 'latency_ms' => 312.0,
        'pricing' => ['prompt' => '0.07', 'completion' => '0.14', 'input_cache_read' => '0.014'],
    ]]);
});

it('rejects a model id that is not author/slug before any request leaves', function () {
    Http::fake();

    foreach (['', 'plain', '../etc/passwd', 'a/b/c', 'a/b?x=1', 'a/..%2F'] as $bad) {
        $this->getJson('/api/ai-assistant/models/providers?model_id='.urlencode($bad))->assertUnprocessable();
    }
    Http::assertNothingSent();
});
