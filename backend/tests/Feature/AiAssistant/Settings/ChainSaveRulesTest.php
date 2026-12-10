<?php

use App\Models\AiAssistantSetting;
use App\Models\AiFallbackModel;
use App\Models\AiOperatingParameterSetting;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// Code review of the spec "migliorie dell'assistente AI": the rules of the chain hold when the chain is saved
// (stories 31, 32, 40), with fixed texts and nothing saved on a refusal.

beforeEach(function () {
    Sanctum::actingAs(ais_super_admin());
});

it('refuses a reserve equal to the new main model, naming its position, and saves nothing', function () {
    ais_fake_openrouter();
    app(AiAssistantSettingsService::class)->current()->update(['model_id' => 'acme/text-pro']);
    AiFallbackModel::query()->create(['position' => 1, 'model_id' => 'acme/vision']);

    $errors = $this->putJson('/api/ai-assistant/settings/chain', ['positions' => [['model_id' => 'acme/vision'], ['model_id' => 'acme/vision']]])
        ->assertUnprocessable()->json('errors');

    expect($errors['positions.1.model_id'][0])->toBe(__('ai_fallback.same_as_main'))
        ->and(chain_row()->model_id)->toBe('acme/text-pro')
        ->and(AiFallbackModel::query()->orderBy('position')->pluck('model_id')->all())->toBe(['acme/vision']);
});

it('refuses a new main model that has more inputs than a reserve, naming the position of the reserve', function () {
    ais_fake_openrouter();

    $errors = $this->putJson('/api/ai-assistant/settings/chain', ['positions' => [['model_id' => 'acme/vision'], ['model_id' => 'acme/text-pro']]])
        ->assertUnprocessable()->json('errors');

    expect($errors['positions.1.model_id'][0])->toBe(__('ai_fallback.missing_inputs', ['inputs' => 'image']));
});

it('takes a new main model that every reserve fits', function () {
    ais_fake_openrouter();

    $this->putJson('/api/ai-assistant/settings/chain', ['positions' => [['model_id' => 'acme/text-pro'], ['model_id' => 'acme/vision']]])->assertOk();

    expect(chain_row()->model_id)->toBe('acme/text-pro')
        ->and(AiFallbackModel::query()->pluck('model_id')->all())->toBe(['acme/vision']);
});

it('puts the provider preference back to the fastest when the main model changes', function () {
    ais_fake_openrouter();
    app(AiAssistantSettingsService::class)->current()->update(['model_id' => 'acme/text-pro', 'preferred_providers' => ['deepinfra/fp8']]);

    $this->putJson('/api/ai-assistant/settings/chain', ['positions' => [['model_id' => 'acme/vision']]])->assertOk();

    expect(chain_row()->preferred_providers)->toBe([]);
});

it('refuses a chain that does not fit the turn duration at the model timeout', function () {
    ais_fake_openrouter();
    AiOperatingParameterSetting::query()->create(['values' => ['agent.max_turn_seconds' => 100, 'timeout_seconds' => 60]]);

    $this->putJson('/api/ai-assistant/settings/chain', ['positions' => [['model_id' => 'deepseek/deepseek-v4-flash-0731'], ['model_id' => 'acme/text-pro']]])
        ->assertUnprocessable()
        ->assertJsonPath('errors.positions.0', __('The models of the chain, each at the model timeout, must fit in the turn duration.'));

    expect(AiFallbackModel::query()->count())->toBe(0);
});

function chain_row(): AiAssistantSetting
{
    return app(AiAssistantSettingsService::class)->current();
}
