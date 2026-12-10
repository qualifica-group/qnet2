<?php

use App\Enums\AiService;
use App\Models\AiAssistantSetting;
use App\Models\AiDirectModelPrice;
use App\Models\AiFallbackModel;
use App\Models\AiOperatingParameterSetting;
use App\Models\AiServiceCredential;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../Anthropic/AnthropicTestHelpers.php';

uses(RefreshDatabase::class);

// Code review of the spec "migliorie dell'assistente AI": the rules of the chain hold whichever section saves
// (spec lines 186, 202, 219; stories 31, 40), with fixed texts and nothing saved on a refusal.

beforeEach(function () {
    Sanctum::actingAs(ais_super_admin());
});

function chain_use_anthropic(string $modelId = 'claude-opus-5-5'): void
{
    Cache::flush();
    config()->set('ai-assistant.anthropic.base_url', 'https://anthropic.test');
    AiServiceCredential::query()->create(['service' => 'anthropic', 'api_key' => ANTHROPIC_TEST_KEY]);
    anthropic_fake([]);
    app(AiAssistantSettingsService::class)->current()->update(['service' => AiService::Anthropic->value, 'model_id' => $modelId]);
}

function chain_price(string $modelId, AiService $service = AiService::Anthropic): void
{
    AiDirectModelPrice::query()->create(['service' => $service, 'model_id' => $modelId, 'input_usd_per_million' => '3', 'output_usd_per_million' => '15']);
}

it('refuses a new main model equal to a saved reserve, naming the position, and saves nothing', function () {
    ais_fake_openrouter();
    app(AiAssistantSettingsService::class)->current()->update(['model_id' => 'acme/text-pro']);
    AiFallbackModel::query()->create(['position' => 1, 'model_id' => 'acme/vision']);

    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'acme/vision'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.model_id.0', __('ai_fallback.reserve_conflict', ['position' => 1, 'reason' => __('ai_fallback.same_as_main')]));

    expect(chain_row()->model_id)->toBe('acme/text-pro')
        ->and(AiFallbackModel::query()->orderBy('position')->pluck('model_id')->all())->toBe(['acme/vision']);
});

it('refuses a new main model that has more inputs than a saved reserve', function () {
    ais_fake_openrouter();
    app(AiAssistantSettingsService::class)->current()->update(['model_id' => 'acme/text-pro']);
    AiFallbackModel::query()->create(['position' => 1, 'model_id' => 'acme/text-pro']);

    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'acme/vision'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.model_id.0', __('ai_fallback.reserve_conflict', ['position' => 1, 'reason' => __('ai_fallback.missing_inputs', ['inputs' => 'image'])]));
});

it('takes a new main model that every saved reserve fits', function () {
    ais_fake_openrouter();
    AiFallbackModel::query()->create(['position' => 1, 'model_id' => 'acme/vision']);

    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'acme/text-pro'])->assertOk();

    expect(chain_row()->model_id)->toBe('acme/text-pro');
});

it('puts the provider preference back to the fastest when the main model changes', function () {
    ais_fake_openrouter();
    app(AiAssistantSettingsService::class)->current()->update(['model_id' => 'acme/text-pro', 'preferred_provider' => 'deepinfra/fp8']);

    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'acme/vision'])->assertOk();

    expect(chain_row()->preferred_provider)->toBeNull();
});

it('refuses a main model of a direct service that has no saved price', function () {
    chain_use_anthropic();
    chain_price('claude-opus-5-5');

    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'claude-haiku-4-5'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.model_id.0', __('ai_fallback.price_missing', ['models' => 'claude-haiku-4-5']));
    expect(chain_row()->model_id)->toBe('claude-opus-5-5');

    chain_price('claude-haiku-4-5');
    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'claude-haiku-4-5'])->assertOk();
});

it('refuses reserves of a direct service that have no saved price, naming each model', function () {
    chain_use_anthropic();
    chain_price('claude-opus-5-5');
    chain_price('claude-old');

    $errors = $this->putJson('/api/ai-assistant/settings/fallbacks', ['reserves' => ['claude-old', 'claude-haiku-4-5']])
        ->assertUnprocessable()->json('errors');

    expect($errors['reserves.1'][0])->toBe(__('ai_fallback.price_missing', ['models' => 'claude-haiku-4-5']))
        ->and(isset($errors['reserves.0']))->toBeFalse()
        ->and(AiFallbackModel::query()->count())->toBe(0);
});

it('refuses a reserve list that does not fit the turn duration at the model timeout', function () {
    ais_fake_openrouter();
    AiOperatingParameterSetting::query()->create(['values' => ['agent.max_turn_seconds' => 100, 'timeout_seconds' => 60]]);

    $this->putJson('/api/ai-assistant/settings/fallbacks', ['reserves' => ['acme/text-pro']])
        ->assertUnprocessable()
        ->assertJsonPath('errors.reserves.0', __('The models of the chain, each at the model timeout, must fit in the turn duration.'));

    expect(AiFallbackModel::query()->count())->toBe(0);
});

function chain_row(): AiAssistantSetting
{
    return app(AiAssistantSettingsService::class)->current();
}
