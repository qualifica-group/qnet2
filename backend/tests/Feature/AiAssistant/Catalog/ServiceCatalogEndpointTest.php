<?php

use App\Enums\AiService;
use App\Models\AiServiceCredential;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../Anthropic/AnthropicTestHelpers.php';

uses(RefreshDatabase::class);

// Spec 0456, tickets 15 and 16: `GET /api/ai-assistant/models?service=` lists the models of that service, read by the backend.

beforeEach(function () {
    Cache::flush();
    Sanctum::actingAs(ais_super_admin());
    config()->set('ai-assistant.anthropic.base_url', 'https://anthropic.test');
    config()->set('ai-assistant.openai.base_url', 'https://openai.test/v1');
    config()->set('ai-assistant.openrouter.base_url', 'https://openrouter.test/api/v1');
    AiServiceCredential::query()->create(['service' => 'anthropic', 'api_key' => ANTHROPIC_TEST_KEY]);
    AiServiceCredential::query()->create(['service' => 'openai', 'api_key' => 'sk-fake-openai-key-4242']);
});

it('lists the Anthropic models of the key, in families, with the cached OpenRouter price, no usage figures and no call to OpenRouter', function () {
    anthropic_fake([]);
    aiapi_price_direct_model(AiService::Anthropic, 'claude-opus-5-5', '5', '25');

    $data = $this->getJson('/api/ai-assistant/models?service=anthropic')->assertOk()->json('data');

    expect(array_column($data['models'], 'id'))->toContain('claude-opus-5-5', 'claude-haiku-4-5')
        ->and(array_column($data['families'], 'name'))->toEqualCanonicalizing(['Opus', 'Haiku'])
        ->and(array_filter(array_column($data['models'], 'tool_usage_7d')))->toBe([])
        ->and($data['unavailable_reason'])->toBeNull()
        ->and(collect($data['models'])->firstWhere('id', 'claude-opus-5-5')['prices'])->toMatchArray(['input' => '5', 'output' => '25'])
        ->and(collect($data['models'])->firstWhere('id', 'claude-haiku-4-5')['prices']['input'])->toBeNull();
    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'openrouter'));
});

it('lists the OpenAI models of the key, with the prices of the public catalog', function () {
    Http::fake([
        'openai.test/v1/models' => Http::response(['data' => [['id' => 'gpt-6.2-astra', 'object' => 'model']]]),
        'openrouter.test/api/v1/models*' => Http::response(['data' => [[
            'id' => 'openai/gpt-6.2-astra', 'canonical_slug' => 'openai/gpt-6.2-astra', 'name' => 'OpenAI: GPT-6.2 Astra', 'created' => 1794938432,
            'context_length' => 1050000, 'architecture' => ['input_modalities' => ['text'], 'output_modalities' => ['text']],
            'pricing' => ['prompt' => '0.000008', 'completion' => '0.00004'], 'supported_parameters' => ['tools'],
        ]]]),
    ]);

    $data = $this->getJson('/api/ai-assistant/models?service=openai')->assertOk()->json('data');

    expect($data['models'])->toHaveCount(1)
        ->and($data['models'][0])->toMatchArray(['id' => 'gpt-6.2-astra', 'trend_rank' => null])
        ->and($data['models'][0]['prices']['input'])->toBe('8');
});

it('answers the fixed unavailable text when the service refuses the key', function () {
    Http::fake(['anthropic.test/*' => Http::response('', 401)]);

    $this->getJson('/api/ai-assistant/models?service=anthropic')->assertStatus(503);
});

it('refuses a service it does not know', function () {
    $this->getJson('/api/ai-assistant/models?service=acme')->assertUnprocessable()->assertJsonValidationErrors(['service']);
});
