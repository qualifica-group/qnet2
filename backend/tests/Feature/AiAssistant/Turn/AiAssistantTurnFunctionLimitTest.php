<?php

use App\Enums\AiSpendPeriod;
use App\Models\AiSpendLimit;
use App\Models\AiTurn;
use App\Models\BusinessFunction;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// spec 0458, ticket 05: the whole turn of a person whose function has run out of its limit

beforeEach(function () {
    aiapi_configure();
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00', 'Europe/Rome'));
});

it('closes the turn with the function that reached its limit, its name and its reset, without calling the model', function () {
    aiapi_fake_agent([aiapi_text_body()]);
    app(AiAssistantSettingsService::class)->current()->update(['spend_period_function' => AiSpendPeriod::Weekly]);
    $function = BusinessFunction::factory()->create(['name' => 'Formazione']);
    AiSpendLimit::query()->create(['business_function_id' => $function->id, 'amount_usd' => '0.01']);
    $user = aiapi_user();
    $user->businessFunctions()->attach($function->id);

    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);

    $turn = aiapi_turn_state(AiTurn::query()->sole())->assertOk()->json('data');
    expect($turn['status'])->toBe('limit_reached')
        ->and($turn['error_code'])->toBe('limit_function')
        ->and($turn['limit'])->toBe(['resets_at' => '2026-12-13T23:00:00+00:00', 'function_name' => 'Formazione'])
        ->and(aiapi_sent('chat/completions'))->toBe([]);
});

it('keeps a person without functions out of the limit of a function', function () {
    aiapi_fake_agent([aiapi_text_body(['Eccomi'])]);
    $function = BusinessFunction::factory()->create();
    AiSpendLimit::query()->create(['business_function_id' => $function->id, 'amount_usd' => '0.00']);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);

    expect(AiTurn::query()->sole()->error_code)->toBeNull();
});
