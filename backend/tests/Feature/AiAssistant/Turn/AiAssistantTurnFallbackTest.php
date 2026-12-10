<?php

use App\Enums\AiTurnErrorCode;
use App\Enums\AiTurnStatus;
use App\Models\AiCallAttempt;
use App\Models\AiCostEntry;
use App\Models\AiFallbackModel;
use App\Models\AiTurn;
use App\Services\AiAssistant\Agent\AgentModelException;
use App\Services\AiAssistant\Agent\AgentRun;
use App\Services\AiAssistant\Agent\MeteredModelCall;
use App\Services\AiAssistant\Agent\TurnPrompt;
use App\Services\AiAssistant\Fallback\ChainPosition;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

// Spec "Catena delle riserve", ADR 0031 rules 1 and 3: the turn goes on with the next model only after an outage.

const FALLBACK_MAIN = 'deepseek/deepseek-v4-flash-0731';
const FALLBACK_RESERVE = 'vendor/chosen-model';

beforeEach(function () {
    Storage::fake('local');
    aiapi_configure();
    AiFallbackModel::query()->create(['position' => 1, 'model_id' => FALLBACK_RESERVE]);
});

/**
 * Scripts the chat completions per model: each model gets the list of its answers in order, a body (200)
 * or a status code. Goes in before the helper's stubs, with a pattern that differs from the helper's, so the first answer is ours.
 *
 * @param  array<string, list<string|int>>  $byModel
 */
function fallback_fake(array $byModel, array $toolResults = []): void
{
    Http::fake(['*/chat/completions' => function (Request $request) use (&$byModel) {
        $next = array_shift($byModel[$request->data()['model']]);

        return is_int($next) ? Http::response('', $next) : Http::response($next, 200, ['Content-Type' => 'text/event-stream']);
    }]);
    // Laravel runs every stub of a request and keeps the first answer: the helper's sequence must not run dry.
    aiapi_fake_agent(array_fill(0, 20, ''), $toolResults);
}

/** @return list<string> the model of each chat completion sent, in order */
function fallback_sent_models(): array
{
    return array_map(fn (array $payload): string => $payload['model'], aiapi_sent('chat/completions'));
}

function fallback_run_turn(): AiTurn
{
    $user = aiapi_user();
    aiapi_send($user, aiapi_conversation($user))->assertStatus(202);

    return AiTurn::query()->latest('id')->firstOrFail();
}

it('goes on with the reserve when the main model is down and records both attempts', function () {
    fallback_fake([FALLBACK_MAIN => [503], FALLBACK_RESERVE => [aiapi_text_body(['Ciao'])]]);

    $turn = fallback_run_turn();

    expect($turn->status)->toBe(AiTurnStatus::Completed)
        ->and($turn->assistant_text)->toBe('Ciao')
        ->and(fallback_sent_models())->toBe([FALLBACK_MAIN, FALLBACK_RESERVE])
        ->and(AiCallAttempt::query()->orderBy('id')->get()->map(fn (AiCallAttempt $a) => [$a->model_id, $a->outcome])->all())
        ->toBe([[FALLBACK_MAIN, 'outage'], [FALLBACK_RESERVE, 'answered']]);
    expect(AiCallAttempt::query()->first()->duration_ms)->toBeInt();
});

it('does not repeat the tools already run when the main model fails on the next round', function () {
    fallback_fake([
        FALLBACK_MAIN => [aiapi_tool_body('list_records', ['{"domain":"work-orders"}']), 503],
        FALLBACK_RESERVE => [aiapi_text_body(['Fatto'])],
    ]);

    $turn = fallback_run_turn();

    $toolCalls = Http::recorded()->filter(fn (array $pair): bool => ($pair[0]->data()['method'] ?? '') === 'tools/call');
    $reserveMessages = aiapi_sent('chat/completions')[2]['messages'];
    expect($turn->status)->toBe(AiTurnStatus::Completed)
        ->and($toolCalls)->toHaveCount(1)
        ->and(fallback_sent_models())->toBe([FALLBACK_MAIN, FALLBACK_MAIN, FALLBACK_RESERVE])
        ->and(end($reserveMessages)['role'])->toBe('tool')
        ->and($turn->usage['tool_calls'])->toBe(1);
});

it('keeps asking the reserve on the rounds that follow the one it answered', function () {
    fallback_fake([
        FALLBACK_MAIN => [503],
        FALLBACK_RESERVE => [aiapi_tool_body('list_records', ['{}']), aiapi_text_body(['Fatto'])],
    ]);

    fallback_run_turn();

    expect(fallback_sent_models())->toBe([FALLBACK_MAIN, FALLBACK_RESERVE, FALLBACK_RESERVE]);
});

it('books the cost to the model that answered and settles the one that failed after it began', function () {
    $broken = "data: {\"model\":\"model-x\",\"choices\":[{\"delta\":{\"content\":\"par\"}}]}\n\n";
    fallback_fake([FALLBACK_MAIN => [$broken], FALLBACK_RESERVE => [aiapi_text_body(['Ciao'], ['cost' => 0.5])]]);

    $turn = fallback_run_turn();

    expect($turn->fresh()->status)->toBe(AiTurnStatus::Completed)
        ->and(AiCostEntry::query()->orderBy('id')->pluck('model_id')->all())->toBe([FALLBACK_MAIN, 'model-x'])
        ->and($turn->fresh()->assistant_text)->toBe('Ciao');
});

it('ends with a fixed text on a rejected key and calls no reserve', function () {
    fallback_fake([FALLBACK_MAIN => [401], FALLBACK_RESERVE => [aiapi_text_body()]]);

    $turn = fallback_run_turn();

    expect($turn->status)->toBe(AiTurnStatus::Failed)
        ->and($turn->error_code)->toBe(AiTurnErrorCode::KeyRejected)
        ->and(fallback_sent_models())->toBe([FALLBACK_MAIN])
        ->and(AiCallAttempt::query()->sole()->outcome)->toBe('key_rejected');
});

it('ends with a fixed text on a bad request and calls no reserve', function () {
    fallback_fake([FALLBACK_MAIN => [400], FALLBACK_RESERVE => [aiapi_text_body()]]);

    $turn = fallback_run_turn();

    expect($turn->status)->toBe(AiTurnStatus::Failed)
        ->and($turn->error_code)->toBe(AiTurnErrorCode::ModelBadRequest)
        ->and(fallback_sent_models())->toBe([FALLBACK_MAIN])
        ->and(AiCallAttempt::query()->sole()->outcome)->toBe('bad_request');
});

it('ends with the unavailable text when every model is down', function () {
    fallback_fake([FALLBACK_MAIN => [500], FALLBACK_RESERVE => [429]]);

    $turn = fallback_run_turn();

    expect($turn->status)->toBe(AiTurnStatus::Failed)
        ->and($turn->error_code)->toBe(AiTurnErrorCode::ModelUnavailable)
        ->and(AiCallAttempt::query()->pluck('outcome')->all())->toBe(['outage', 'outage']);
});

/** @return array{MeteredModelCall, AgentRun, AiEffectiveSettings} */
function fallback_unit(): array
{
    $turn = AiTurn::factory()->create();
    $settings = new AiEffectiveSettings(true, FALLBACK_MAIN, ['zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true, 'sort' => 'throughput'], null, null, reserves: [new ChainPosition(FALLBACK_RESERVE)]);

    return [app(MeteredModelCall::class), new AgentRun($turn), $settings];
}

it('stops the chain at the end of the turn time with the timeout text and no call', function () {
    fallback_fake([FALLBACK_MAIN => [aiapi_text_body()]]);
    [$metered, $run, $settings] = fallback_unit();
    $run->carriedSeconds = 100000.0;

    try {
        $metered->call($run, $settings, new TurnPrompt('', [NeutralMessage::user('hi')]), fn () => null);
        $this->fail('expected an exception');
    } catch (AgentModelException $e) {
        expect($e->errorCode)->toBe(AiTurnErrorCode::TurnTimeout);
    }

    expect(aiapi_sent('chat/completions'))->toBe([]);
});

it('clears the partial text already streamed when the chain moves to the next model', function () {
    $broken = "data: {\"model\":\"model-x\",\"choices\":[{\"delta\":{\"content\":\"par\"}}]}\n\n";
    fallback_fake([FALLBACK_MAIN => [$broken], FALLBACK_RESERVE => [aiapi_text_body(['Ci', 'ao'])]]);
    [$metered, $run, $settings] = fallback_unit();
    $seen = [];

    $metered->call($run, $settings, new TurnPrompt('', [NeutralMessage::user('hi')]), function (string $fragment) use ($run, &$seen) {
        $run->text .= $fragment;
        $seen[] = $run->text;
    });

    expect($seen)->toBe(['par', 'Ci', 'Ciao'])->and($run->text)->toBe('Ciao');
});
