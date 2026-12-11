<?php

use App\Enums\AiMessageRole;
use App\Enums\AiSpendPeriod;
use App\Enums\AiTurnErrorCode;
use App\Enums\AiTurnStatus;
use App\Jobs\AiAssistant\ExpireAiPreview;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiTurn;
use App\Services\AiAssistant\Agent\AiTurnRunner;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Events\ResponseReceived;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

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

/** A text round whose declared cost is 2.5 USD, over a cap of 1.00. */
function limit_costly_text(string $text): string
{
    return str_replace('"cost":0.0012', '"cost":2.5', aiapi_text_body([$text]));
}

/** The conversation as the page reloads it. */
function limit_reload(AiConversation $conversation): array
{
    app('auth')->forgetGuards();
    Sanctum::actingAs($conversation->user);

    return test()->getJson("/api/ai-assistant/conversations/{$conversation->id}")->assertOk()->json('data');
}

it('saves the final answer of a call whose cost passes the limit, so it survives a reload', function () {
    aiapi_fake_agent([limit_costly_text('The paid answer')]);
    limit_settings(['spend_cap_person_usd' => '1.00']);
    $user = aiapi_user();
    $conversation = aiapi_conversation($user);

    aiapi_send($user, $conversation)->assertStatus(202);

    $turn = AiTurn::query()->sole();
    $reloaded = limit_reload($conversation);
    expect($turn->status)->toBe(AiTurnStatus::LimitReached)
        ->and($turn->error_code)->toBe(AiTurnErrorCode::LimitPerson)
        ->and($turn->limit_resets_at)->not->toBeNull()
        ->and($turn->assistant_text)->toBe('The paid answer')
        ->and($turn->assistant_message_id)->not->toBeNull()
        ->and(AiMessage::query()->find($turn->assistant_message_id)->only(['role', 'content', 'model', 'input_tokens', 'output_tokens']))
        ->toBe(['role' => AiMessageRole::Assistant, 'content' => 'The paid answer', 'model' => 'model-x', 'input_tokens' => 100, 'output_tokens' => 20])
        ->and(collect($reloaded['messages'])->pluck('content')->all())->toBe(['How do I create a quote?', 'The paid answer'])
        ->and($reloaded['last_turn']['error_code'])->toBe('limit_person');
});

it('saves no answer and runs no tool when the call that passes the limit asks for tools', function () {
    aiapi_fake_agent([str_replace('"cost":0.0005', '"cost":2.5', aiapi_tool_body('list_records', ['{}'])), aiapi_text_body()]);
    limit_settings(['spend_cap_person_usd' => '1.00']);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);

    $turn = AiTurn::query()->sole();
    expect($turn->status)->toBe(AiTurnStatus::LimitReached)
        ->and($turn->assistant_message_id)->toBeNull()
        ->and($turn->assistant_text)->toBeNull()
        ->and(AiMessage::query()->where('role', 'assistant')->count())->toBe(0)
        ->and(collect(aiapi_sent('connector.test'))->pluck('method')->all())->toBe(['tools/list']);
});

it('never saves the summary of the memory as a message when its call passes the limit', function () {
    config(['ai-assistant.memory.summary_threshold_percent' => 70, 'ai-assistant.memory.keep_recent_turns' => 1]);
    aiapi_fake_agent([limit_costly_text('THE SUMMARY'), aiapi_text_body(['final'])], contextLength: 3000);
    limit_settings(['spend_cap_person_usd' => '1.00']);
    $user = aiapi_user();
    $conversation = aiapi_conversation($user);
    foreach (range(1, 3) as $n) {
        AiMessage::factory()->for($conversation, 'conversation')->create(['content' => "old question {$n} ".str_repeat('q', 600)]);
        AiMessage::factory()->for($conversation, 'conversation')->assistant()->create(['content' => "old answer {$n} ".str_repeat('a', 600)]);
    }

    aiapi_send($user, $conversation)->assertStatus(202);

    $turn = AiTurn::query()->sole();
    expect($turn->status)->toBe(AiTurnStatus::LimitReached)
        ->and($turn->assistant_text)->toBeNull()
        ->and($turn->assistant_message_id)->toBeNull()
        ->and(AiMessage::query()->where('content', 'like', '%THE SUMMARY%')->exists())->toBeFalse()
        ->and(aiapi_sent('chat/completions'))->toHaveCount(1);
});

// DECISION (spec 0458, D-18): the outcome of a write nobody has been told yet keeps its precedence; the answer of the
// final call is dropped in that case, because the turn row holds one assistant message and the outcome must not be lost.
it('tells the outcome of a confirmed write instead of the final answer when both exist', function () {
    Queue::fake([ExpireAiPreview::class]);
    [$turn] = aiapi_waiting_turn(modelRounds: [limit_costly_text('The paid answer')]);
    limit_settings(['spend_cap_person_usd' => '1.00']);
    Queue::fake();
    aiapi_decide($turn, 'confirm')->assertStatus(202);

    app(AiTurnRunner::class)->run($turn->id);

    $closed = $turn->fresh();
    expect($closed->status)->toBe(AiTurnStatus::LimitReached)
        ->and($closed->assistant_text)->toContain('was confirmed and written')
        ->and(AiMessage::query()->find($closed->assistant_message_id)->content)->toBe($closed->assistant_text)
        ->and(AiMessage::query()->where('content', 'The paid answer')->exists())->toBeFalse()
        ->and($closed->resume_state)->toBeNull();
});

it('saves nothing when the turn was cancelled while the model answered', function () {
    aiapi_fake_agent([limit_costly_text('The paid answer')]);
    limit_settings(['spend_cap_person_usd' => '1.00']);
    $user = aiapi_user();
    $conversation = aiapi_conversation($user);
    Event::listen(ResponseReceived::class, function (ResponseReceived $event): void {
        if (str_contains($event->request->url(), 'chat/completions')) {
            AiTurn::query()->update(['status' => AiTurnStatus::Cancelled]);
        }
    });

    aiapi_send($user, $conversation)->assertStatus(202);

    expect(AiTurn::query()->sole()->assistant_message_id)->toBeNull()
        ->and(AiMessage::query()->where('role', 'assistant')->count())->toBe(0);
});
