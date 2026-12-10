<?php

use App\Enums\AiService;
use App\Models\AiDirectModelPrice;
use App\Models\AiServiceCredential;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../Anthropic/AnthropicTestHelpers.php';

uses(RefreshDatabase::class);

// Spec 0456, story 34: the main model is one of the models of the service in force, and a reasoning level the
// new model does not take is dropped when the model changes.
// REQUIREMENT CHANGED (review of the spec 0456 follow-up, spec line 202): a main model of a direct service
// needs a saved price, so the models of these tests have one.

beforeEach(function () {
    Cache::flush();
    config()->set('ai-assistant.anthropic.base_url', 'https://anthropic.test');
    AiServiceCredential::query()->create(['service' => 'anthropic', 'api_key' => ANTHROPIC_TEST_KEY]);
    anthropic_fake([]);
    foreach (['claude-opus-5-5', 'claude-haiku-4-5', 'claude-old'] as $modelId) {
        AiDirectModelPrice::query()->create(['service' => AiService::Anthropic, 'model_id' => $modelId, 'input_usd_per_million' => '3', 'output_usd_per_million' => '15']);
    }
    app(AiAssistantSettingsService::class)->current()->update(['service' => AiService::Anthropic->value, 'model_id' => 'claude-opus-5-5', 'reasoning_effort' => 'max']);
    Sanctum::actingAs(ais_super_admin());
});

it('saves a model of the service in force and refuses one the service does not list', function () {
    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'claude-haiku-4-5'])->assertOk();
    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'acme/text-pro'])
        ->assertUnprocessable()->assertJsonValidationErrors(['model_id']);

    expect(app(AiAssistantSettingsService::class)->current()->model_id)->toBe('claude-haiku-4-5');
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'openrouter'));
});

it('drops the saved reasoning level when the new model does not take it', function () {
    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'claude-old'])->assertOk();

    expect(app(AiAssistantSettingsService::class)->current()->reasoning_effort)->toBeNull();
});

it('keeps the saved reasoning level when the new model takes it', function () {
    app(AiAssistantSettingsService::class)->current()->update(['reasoning_effort' => 'high']);

    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'claude-old'])->assertOk();

    expect(app(AiAssistantSettingsService::class)->current()->reasoning_effort)->toBe('high');
});
