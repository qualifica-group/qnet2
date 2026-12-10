<?php

use App\Models\AiServiceCredential;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// Seam: GET /api/ai-assistant/catalog/providers (spec 0456, "Fornitori del modello"), super-admin only, filtered by the saved criteria.

const APC_URL = '/api/ai-assistant/catalog/providers?service=openrouter&model=acme/text-pro';

function apc_endpoint(string $tag): array
{
    return [
        'tag' => $tag, 'provider_name' => ucfirst($tag), 'supported_parameters' => ['tools', 'parallel_tool_calls', 'max_tokens', 'reasoning'], 'quantization' => 'fp8',
        'uptime_last_30m' => 99.5,
        'latency_last_30m' => ['p50' => 312.0], 'throughput_last_30m' => ['p50' => 193.5],
        'pricing' => ['prompt' => '0.00000007', 'completion' => '0.00000014', 'input_cache_read' => '0.000000014'],
    ];
}

beforeEach(function () {
    Cache::flush();
    config()->set('ai-assistant.openrouter.base_url', 'https://openrouter.test/api/v1');
    AiServiceCredential::query()->updateOrCreate(['service' => 'openrouter'], ['api_key' => 'sk-or-fake-route-key']);
    Http::fake([
        'openrouter.test/api/v1/models/acme/text-pro/endpoints' => Http::response(['data' => ['endpoints' => [apc_endpoint('fast'), apc_endpoint('keeps-data')]]]),
        'openrouter.test/api/v1/endpoints/zdr' => Http::response(['data' => [['model_id' => 'acme/text-pro', 'tag' => 'fast', 'safety_retention' => false]]]),
    ]);
    Sanctum::actingAs(ais_super_admin());
});

it('lists the providers with the speed status, keeping only zero retention while the criteria ask for it', function () {
    $response = $this->getJson(APC_URL)->assertOk();

    expect($response->json('data.items'))->toHaveCount(1)
        ->and($response->json('data.items.0'))->toMatchArray(['name' => 'Fast', 'tag' => 'fast', 'latency_ms' => 312, 'throughput_tps' => 193.5, 'zdr' => true])
        ->and($response->json('data.speed'))->toBe('available')
        ->and($response->getContent())->not->toContain('sk-or-fake-route-key');
});

it('lists every provider that supports tools once the criteria no longer ask for zero retention', function () {
    $this->putJson('/api/ai-assistant/settings/routing', ['zdr' => false, 'data_collection' => 'allow'])->assertOk();

    expect(collect($this->getJson(APC_URL)->assertOk()->json('data.items'))->pluck('tag')->all())->toBe(['fast', 'keeps-data']);
});

it('serves the second answer from the cache, and a new criteria set does not reuse it', function () {
    $this->getJson(APC_URL)->assertOk();
    $this->getJson(APC_URL)->assertOk();
    Http::assertSentCount(2);

    $this->putJson('/api/ai-assistant/settings/routing', ['zdr' => false, 'data_collection' => 'allow'])->assertOk();
    $this->getJson(APC_URL)->assertOk();
    Http::assertSentCount(3);
});

it('answers the fixed text with 503 when OpenRouter does not answer', function () {
    Http::fake(['openrouter.test/api/v1/models/acme/broken/endpoints' => Http::response('boom', 500)]);

    $this->getJson('/api/ai-assistant/catalog/providers?service=openrouter&model=acme/broken')->assertStatus(503)->assertJsonPath('message', 'The model list is not available. Try again later.');
});

it('rejects a service other than OpenRouter and a model id that is not author/slug before any request leaves', function () {
    Http::fake();

    $this->getJson('/api/ai-assistant/catalog/providers?service=anthropic&model=acme/text-pro')->assertUnprocessable();
    foreach (['', 'plain', '../etc/passwd', 'a/b/c', 'a/b?x=1', 'a/..%2F'] as $bad) {
        $this->getJson('/api/ai-assistant/catalog/providers?service=openrouter&model='.urlencode($bad))->assertUnprocessable();
    }
    Http::assertNothingSent();
});

it('answers 403 to a user who is not super-admin', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson(APC_URL)->assertForbidden();
});

it('lists only the providers that carry what the position sends, and the level of the position changes the answer', function () {
    Http::fake([
        'openrouter.test/api/v1/models/acme/params-pro/endpoints' => Http::response(['data' => ['endpoints' => [
            ['tag' => 'full', 'provider_name' => 'Full', 'supported_parameters' => ['tools', 'parallel_tool_calls', 'max_tokens', 'reasoning'], 'pricing' => []],
            ['tag' => 'no-reasoning', 'provider_name' => 'NoReasoning', 'supported_parameters' => ['tools', 'parallel_tool_calls', 'max_tokens'], 'pricing' => []],
            ['tag' => 'tools-only', 'provider_name' => 'ToolsOnly', 'supported_parameters' => ['tools'], 'pricing' => []],
        ]]]),
    ]);
    $this->putJson('/api/ai-assistant/settings/routing', ['zdr' => false, 'data_collection' => 'allow'])->assertOk();

    $url = '/api/ai-assistant/catalog/providers?service=openrouter&model=acme/params-pro';
    expect(collect($this->getJson($url)->assertOk()->json('data.items'))->pluck('tag')->all())->toBe(['full', 'no-reasoning'])
        ->and(collect($this->getJson($url.'&reasoning_effort=low')->assertOk()->json('data.items'))->pluck('tag')->all())->toBe(['full']);
});
