<?php

use App\Enums\AiService;
use App\Models\AiServiceCredential;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../Anthropic/AnthropicTestHelpers.php';

uses(RefreshDatabase::class);

// The chain is made of models of the service in force; the provider is an OpenRouter choice only.

beforeEach(function () {
    Cache::flush();
    config()->set('ai-assistant.anthropic.base_url', 'https://anthropic.test');
    AiServiceCredential::query()->create(['service' => 'anthropic', 'api_key' => ANTHROPIC_TEST_KEY]);
    anthropic_fake([]);
    foreach (['claude-opus-5-5', 'claude-haiku-4-5', 'claude-old'] as $modelId) {
        aiapi_price_direct_model(AiService::Anthropic, $modelId);
    }
    app(AiAssistantSettingsService::class)->current()->update(['service' => AiService::Anthropic->value, 'model_id' => 'claude-opus-5-5', 'reasoning_effort' => 'max']);
    Sanctum::actingAs(ais_super_admin());
});

it('saves models of the service in force and refuses one the service does not list', function () {
    $this->putJson('/api/ai-assistant/settings/chain', ['positions' => [['model_id' => 'claude-haiku-4-5'], ['model_id' => 'claude-old']]])->assertOk();
    $this->putJson('/api/ai-assistant/settings/chain', ['positions' => [['model_id' => 'acme/text-pro']]])
        ->assertUnprocessable()->assertJsonValidationErrors(['positions.0.model_id']);

    expect(app(AiAssistantSettingsService::class)->current()->model_id)->toBe('claude-haiku-4-5');
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'openrouter'));
});

it('refuses a preferred provider on a direct service', function () {
    $this->putJson('/api/ai-assistant/settings/chain', ['positions' => [['model_id' => 'claude-opus-5-5', 'preferred_providers' => ['fast']]]])
        ->assertUnprocessable()
        ->assertJsonPath('errors', ['positions.0.preferred_providers.0' => [__('ai_fallback.provider_needs_openrouter')]]);
});

it('gives the default level to a new main model and keeps the level of a model already in the chain', function () {
    $this->putJson('/api/ai-assistant/settings/chain', ['positions' => [['model_id' => 'claude-haiku-4-5']]])->assertOk();
    expect(app(AiAssistantSettingsService::class)->current()->reasoning_effort)->toBeNull();

    app(AiAssistantSettingsService::class)->current()->update(['model_id' => 'claude-old', 'reasoning_effort' => 'high']);
    $this->putJson('/api/ai-assistant/settings/chain', ['positions' => [['model_id' => 'claude-old'], ['model_id' => 'claude-haiku-4-5']]])->assertOk();
    expect(app(AiAssistantSettingsService::class)->current()->reasoning_effort)->toBe('high');
});
