<?php

use App\Enums\AiSpendPeriod;
use App\Enums\AiTurnErrorCode;
use App\Enums\AiTurnStatus;
use App\Models\AiMessage;
use App\Models\AiTurn;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// spec 0458: the whole turn, from the sent message to the limit the person reads, with a model that is never real

beforeEach(function () {
    aiapi_configure();
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00', 'Europe/Rome'));
});

function limit_settings(array $values): void
{
    app(AiAssistantSettingsService::class)->current()->update($values);
}

function limit_read(AiTurn $turn): array
{
    return aiapi_turn_state($turn)->assertOk()->json('data');
}

it('closes the turn with the person limit and the instant it resets, without calling the model', function () {
    aiapi_fake_agent([aiapi_text_body()]);
    limit_settings(['spend_cap_person_usd' => '0.01', 'spend_period_person' => AiSpendPeriod::Weekly]);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), ['content' => 'keep me'])->assertStatus(202);

    $turn = limit_read(AiTurn::query()->sole());
    expect($turn['status'])->toBe('limit_reached')
        ->and($turn['error_code'])->toBe('limit_person')
        ->and($turn['limit'])->toBe(['resets_at' => '2026-12-13T23:00:00+00:00', 'function_name' => null])
        ->and(aiapi_sent('chat/completions'))->toBe([])
        ->and(AiMessage::query()->where('content', 'keep me')->exists())->toBeTrue();
});

it('closes the turn with the company limit and its reset', function () {
    aiapi_fake_agent([aiapi_text_body()]);
    limit_settings(['spend_cap_total_usd' => '0.01', 'spend_period_total' => AiSpendPeriod::Daily]);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);

    $turn = limit_read(AiTurn::query()->sole());
    expect($turn['error_code'])->toBe('limit_total')
        ->and($turn['limit']['resets_at'])->toBe('2026-12-10T23:00:00+00:00');
});

it('reads the limit that resets last when two limits are reached together', function (AiSpendPeriod $person, AiSpendPeriod $company, string $code, string $resetsAt) {
    aiapi_fake_agent([aiapi_text_body()]);
    limit_settings(['spend_cap_person_usd' => '0.01', 'spend_cap_total_usd' => '0.01', 'spend_period_person' => $person, 'spend_period_total' => $company]);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);

    $turn = limit_read(AiTurn::query()->sole());
    expect($turn['error_code'])->toBe($code)->and($turn['limit']['resets_at'])->toBe($resetsAt);
})->with([
    'the company resets last' => [AiSpendPeriod::Daily, AiSpendPeriod::Monthly, 'limit_total', '2026-12-31T23:00:00+00:00'],
    'the person resets last' => [AiSpendPeriod::Monthly, AiSpendPeriod::Weekly, 'limit_person', '2026-12-31T23:00:00+00:00'],
]);

it('closes a limit at zero as not available, without a date and without calling the model', function (string $field) {
    aiapi_fake_agent([aiapi_text_body()]);
    limit_settings([$field => '0']);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);

    $turn = limit_read(AiTurn::query()->sole());
    expect($turn['status'])->toBe('limit_reached')
        ->and($turn['error_code'])->toBe('limit_blocked')
        ->and($turn['limit'])->toBeNull()
        ->and(aiapi_sent('chat/completions'))->toBe([]);
})->with(['person' => ['spend_cap_person_usd'], 'company' => ['spend_cap_total_usd']]);

it('carries the limit also when the real cost of the call is what passes it', function () {
    aiapi_fake_agent([str_replace('"cost":0.0005', '"cost":2.5', aiapi_tool_body('list_records', ['{}'])), aiapi_text_body()]);
    limit_settings(['spend_cap_person_usd' => '1.00']);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);

    $turn = limit_read(AiTurn::query()->sole());
    expect($turn['error_code'])->toBe('limit_person')
        ->and($turn['limit']['resets_at'])->toBe('2026-12-31T23:00:00+00:00')
        ->and(aiapi_sent('chat/completions'))->toHaveCount(1);
});

it('runs the next message once the limit is raised, with the same conversation', function () {
    aiapi_fake_agent([aiapi_text_body(['Eccomi'])]);
    limit_settings(['spend_cap_person_usd' => '0.01']);
    $user = aiapi_user();
    $conversation = aiapi_conversation($user);
    aiapi_send($user, $conversation)->assertStatus(202);
    expect(AiTurn::query()->sole()->status)->toBe(AiTurnStatus::LimitReached);

    limit_settings(['spend_cap_person_usd' => '100.00']);
    aiapi_send($user, $conversation, ['content' => 'again'])->assertStatus(202);

    $last = AiTurn::query()->latest('id')->first();
    expect($last->status)->toBe(AiTurnStatus::Completed)
        ->and($last->error_code)->toBeNull()
        ->and($last->limit_resets_at)->toBeNull()
        ->and(AiTurnErrorCode::from('limit_blocked')->isLimit())->toBeTrue();
});
