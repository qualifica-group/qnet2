<?php

use App\Enums\AiTurnErrorCode;
use App\Enums\AiTurnStatus;
use App\Models\AiCostEntry;
use App\Models\AiSpendLimit;
use App\Models\AiTurn;
use App\Models\BusinessFunction;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// spec 0458, ticket 04: the limit in force of a person decides the stop of the turn, with the model of OpenRouter faked

beforeEach(function () {
    aiapi_configure();
});

it('stops a person with an own limit at their amount, not at the general one, with no call to the model', function () {
    aiapi_fake_agent([aiapi_text_body()]);
    app(AiAssistantSettingsService::class)->current()->update(['spend_cap_person_usd' => '5.00']);
    $user = aiapi_user();
    AiSpendLimit::query()->create(['user_id' => $user->id, 'amount_usd' => '0.01']);

    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);

    expect(AiTurn::query()->sole()->status)->toBe(AiTurnStatus::LimitReached)
        ->and(AiTurn::query()->sole()->error_code)->toBe(AiTurnErrorCode::LimitPerson)
        ->and(aiapi_sent('chat/completions'))->toBe([])
        ->and(AiCostEntry::query()->count())->toBe(0);
});

it('lets a person with a higher own limit go on where the general limit would stop them', function () {
    aiapi_fake_agent([aiapi_text_body()]);
    app(AiAssistantSettingsService::class)->current()->update(['spend_cap_person_usd' => '0.01']);
    $user = aiapi_user();
    AiSpendLimit::query()->create(['user_id' => $user->id, 'amount_usd' => '5.00']);

    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);

    expect(AiTurn::query()->sole()->status)->not->toBe(AiTurnStatus::LimitReached)
        ->and(aiapi_sent('chat/completions'))->toHaveCount(1);
});

it('stops a person without an own limit at the amount for each person of their function', function () {
    aiapi_fake_agent([aiapi_text_body()]);
    app(AiAssistantSettingsService::class)->current()->update(['spend_cap_person_usd' => '5.00']);
    $user = aiapi_user();
    $function = BusinessFunction::factory()->create();
    $function->users()->attach($user->id);
    AiSpendLimit::query()->create(['business_function_id' => $function->id, 'member_amount_usd' => '0.01']);

    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);

    expect(AiTurn::query()->sole()->error_code)->toBe(AiTurnErrorCode::LimitPerson)->and(aiapi_sent('chat/completions'))->toBe([]);
});
