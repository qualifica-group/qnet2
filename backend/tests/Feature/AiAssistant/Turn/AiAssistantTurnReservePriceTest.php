<?php

use App\Enums\AiService;
use App\Enums\AiTurnErrorCode;
use App\Enums\AiTurnStatus;
use App\Jobs\AiAssistant\ExpireAiPreview;
use App\Models\AiCallAttempt;
use App\Models\AiCostReservation;
use App\Models\AiDirectModelPrice;
use App\Models\AiFallbackModel;
use App\Models\AiServiceCredential;
use App\Models\AiTurn;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../Anthropic/AnthropicTestHelpers.php';

uses(RefreshDatabase::class);

// Code review of the spec "migliorie dell'assistente AI", spec line 202: a reserve of a direct service with no
// saved price stops the turn with the fixed price error, and the attempt is in the register.

it('stops the turn on the reserve without a price and records the attempt', function () {
    Storage::fake('local');
    Cache::flush();
    aiapi_configure();
    Queue::fake([ExpireAiPreview::class]);
    config()->set('ai-assistant.anthropic.base_url', 'https://anthropic.test');
    app(AiAssistantSettingsService::class)->current()->update(['service' => AiService::Anthropic->value, 'model_id' => 'claude-opus-5-5']);
    AiServiceCredential::query()->create(['service' => 'anthropic', 'api_key' => 'sk-fake-anthropic-key-0000']);
    AiDirectModelPrice::query()->create(['service' => AiService::Anthropic, 'model_id' => 'claude-opus-5-5', 'input_usd_per_million' => '3', 'output_usd_per_million' => '15']);
    AiFallbackModel::query()->create(['position' => 1, 'model_id' => 'claude-haiku-4-5']);
    anthropic_fake(['{"type":"error","error":{"type":"overloaded_error","message":"x"}}'], 529);
    aiapi_fake_agent([]);

    $user = aiapi_user();
    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);
    $turn = AiTurn::query()->latest('id')->firstOrFail();

    expect($turn->status)->toBe(AiTurnStatus::Failed)
        ->and($turn->error_code)->toBe(AiTurnErrorCode::ModelPriceMissing)
        ->and(AiCallAttempt::query()->orderBy('id')->get()->map(fn (AiCallAttempt $a) => [$a->model_id, $a->outcome])->all())
        ->toBe([['claude-opus-5-5', 'outage'], ['claude-haiku-4-5', 'price_missing']])
        ->and(AiCostReservation::query()->count())->toBe(0);
});
