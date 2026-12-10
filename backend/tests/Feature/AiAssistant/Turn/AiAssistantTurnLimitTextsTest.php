<?php

use App\Enums\AiTurnErrorCode;
use App\Enums\AiTurnStatus;
use App\Models\AiTurn;
use App\Services\AiAssistant\Agent\AgentRun;
use App\Services\AiAssistant\Agent\AgentTurnLimitException;
use App\Services\AiAssistant\Agent\AiTurnCloser;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    aiapi_configure();
});

function limit_turn(AiTurnStatus $status, array $attributes = []): AiTurn
{
    $conversation = aiapi_conversation(aiapi_user());

    return AiTurn::factory()->status($status)->create(['ai_conversation_id' => $conversation->id, ...$attributes]);
}

function limit_closed_turn(AiTurnErrorCode $code, ?CarbonImmutable $resetsAt = null, ?string $functionName = null): AiTurn
{
    $turn = limit_turn(AiTurnStatus::Running);

    app(AiTurnCloser::class)->close(new AgentRun($turn->load('conversation')), AiTurnStatus::LimitReached, $code, $resetsAt, $functionName);

    return $turn->fresh();
}

it('a turn closed by a limit carries the instant of the next reset and the function name', function () {
    $resetsAt = CarbonImmutable::parse('2026-12-13T23:00:00Z');
    $turn = limit_closed_turn(AiTurnErrorCode::LimitPerson, $resetsAt, 'Formazione');

    aiapi_turn_state($turn)->assertOk()
        ->assertJsonPath('data.status', 'limit_reached')
        ->assertJsonPath('data.error_code', 'limit_person')
        ->assertJsonPath('data.limit.resets_at', '2026-12-13T23:00:00+00:00')
        ->assertJsonPath('data.limit.function_name', 'Formazione');
});

it('a turn closed by a limit without data, and a turn saved before the data existed, have no limit', function () {
    $blocked = limit_closed_turn(AiTurnErrorCode::LimitBlocked);
    $old = limit_turn(AiTurnStatus::LimitReached, ['error_code' => AiTurnErrorCode::LimitTotal]);

    aiapi_turn_state($blocked)->assertOk()->assertJsonPath('data.error_code', 'limit_blocked')->assertJsonPath('data.limit', null);
    aiapi_turn_state($old)->assertOk()->assertJsonPath('data.error_code', 'limit_total')->assertJsonPath('data.limit', null);
});

it('a limit stop thrown with data is the limit_reached close of the runner', function (AiTurnErrorCode $code) {
    $failure = app(AiTurnCloser::class)->failureOf(new AgentTurnLimitException($code));

    expect($failure)->toBe([AiTurnStatus::LimitReached, $code]);
})->with([AiTurnErrorCode::LimitPerson, AiTurnErrorCode::LimitTotal, AiTurnErrorCode::LimitBlocked]);

it('reopening the conversation shows the same limit turn', function () {
    $turn = limit_closed_turn(AiTurnErrorCode::LimitTotal, CarbonImmutable::parse('2026-12-13T23:00:00Z'));
    $user = $turn->conversation->user;
    app('auth')->forgetGuards();

    test()->withHeader('Authorization', 'Bearer '.$user->createToken('read')->plainTextToken)
        ->getJson("/api/ai-assistant/conversations/{$turn->ai_conversation_id}")
        ->assertOk()
        ->assertJsonPath('data.last_turn.id', $turn->id)
        ->assertJsonPath('data.last_turn.limit.resets_at', '2026-12-13T23:00:00+00:00');
});

it('the fixed texts of the limits carry no amount and never say monthly', function (AiTurnErrorCode $code) {
    expect(mb_strtolower($code->message('en')))->not->toContain('monthly')
        ->and(mb_strtolower($code->message('it')))->not->toContain('mensile');
})->with([AiTurnErrorCode::LimitPerson, AiTurnErrorCode::LimitTotal, AiTurnErrorCode::LimitBlocked]);
