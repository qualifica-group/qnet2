<?php

use App\Enums\AiService;
use App\Models\AiFallbackModel;
use App\Models\AiServiceCredential;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../Anthropic/AnthropicTestHelpers.php';

uses(RefreshDatabase::class);

// Ticket 04: a model of a direct service without a price in the public OpenRouter catalog cannot be in the chain.

beforeEach(function () {
    Cache::flush();
    config()->set('ai-assistant.anthropic.base_url', 'https://anthropic.test');
    AiServiceCredential::query()->create(['service' => 'anthropic', 'api_key' => ANTHROPIC_TEST_KEY]);
    anthropic_fake([]);
    app(AiAssistantSettingsService::class)->current()->update(['service' => AiService::Anthropic->value, 'model_id' => 'claude-opus-5-5']);
    aiapi_price_direct_model(AiService::Anthropic, 'claude-opus-5-5');
    aiapi_price_direct_model(AiService::Anthropic, 'claude-old');
    Sanctum::actingAs(ais_super_admin());
});

function chain_price_positions(string ...$modelIds): array
{
    return array_map(fn (string $id): array => ['model_id' => $id, 'reasoning_effort' => null, 'preferred_provider' => null], $modelIds);
}

it('refuses a reserve without a price, naming its position, and saves nothing', function () {
    $errors = $this->putJson('/api/ai-assistant/settings/chain', ['positions' => chain_price_positions('claude-opus-5-5', 'claude-old', 'claude-haiku-4-5')])
        ->assertUnprocessable()->json('errors');

    expect($errors['positions.2.model_id'][0])->toBe(__('ai_fallback.price_missing', ['models' => 'claude-haiku-4-5']))
        ->and(isset($errors['positions.1.model_id']))->toBeFalse()
        ->and(AiFallbackModel::query()->count())->toBe(0);
});

it('refuses a main model without a price at position 0', function () {
    $errors = $this->putJson('/api/ai-assistant/settings/chain', ['positions' => chain_price_positions('claude-haiku-4-5')])->assertUnprocessable()->json('errors');

    expect($errors['positions.0.model_id'][0])->toBe(__('ai_fallback.price_missing', ['models' => 'claude-haiku-4-5']));
});

it('takes a chain whose models all have a price', function () {
    $this->putJson('/api/ai-assistant/settings/chain', ['positions' => chain_price_positions('claude-opus-5-5', 'claude-old')])->assertOk();

    expect(AiFallbackModel::query()->pluck('model_id')->all())->toBe(['claude-old']);
});
