<?php

use App\Services\AiAssistant\Agent\OpenRouter\OpenRouterUsage;
use App\Services\AiAssistant\Agent\OpenRouterAgentClient;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\ToolDefinition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    aiapi_configure(openLinks: false);
});

/** The call of the turn with the routing of the settings and the price ceiling of the reservation already in the request. */
function agent_client_request(array $tools = []): ModelRequest
{
    return new ModelRequest(
        modelId: 'vendor/model-y', system: 'SYSTEM', messages: [NeutralMessage::user('hi')], tools: $tools,
        maxOutputTokens: 4096, timeoutSeconds: 120, connectTimeoutSeconds: 10,
        routing: ['zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true, 'sort' => 'throughput', 'max_price' => ['prompt' => '1', 'completion' => '2', 'request' => '0']],
        sessionId: '7',
    );
}

function agent_client_call(string $body, int $status = 200, array $tools = [], ?callable $onText = null)
{
    Http::fake(['openrouter.test/*' => Http::response($body, $status, ['Content-Type' => 'text/event-stream'])]);

    return app(OpenRouterAgentClient::class)->complete(agent_client_request($tools), $onText);
}

it('streams the text, reports each fragment and reads usage with cost, cache and reasoning tokens', function () {
    $seen = [];

    $result = agent_client_call(aiapi_text_body(['Ci', 'ao']), onText: function (string $fragment) use (&$seen): void {
        $seen[] = $fragment;
    });

    expect($result->text)->toBe('Ciao')
        ->and($seen)->toBe(['Ci', 'ao'])
        ->and($result->toolCalls)->toBe([])
        ->and($result->finishReason)->toBe('stop')
        ->and($result->model)->toBe('model-x')
        ->and($result->usage->reportedCostUsd)->toBe('0.001200000000')
        ->and($result->usage->cacheReadTokens)->toBe(40)
        ->and($result->usage->reasoningTokens)->toBe(5)
        ->and($result->usage->inputTokens)->toBe(100);
});

it('sends the routing, session id, tools and the key, and nothing else about the person', function () {
    $tools = [new ToolDefinition('list_records', 'd', ['type' => 'object'])];
    $wireTools = [['type' => 'function', 'function' => ['name' => 'list_records', 'description' => 'd', 'parameters' => ['type' => 'object']]]];

    agent_client_call(aiapi_text_body(), tools: $tools);

    Http::assertSent(function (Request $request) use ($wireTools): bool {
        $payload = $request->data();

        return $request->url() === AIAPI_OPENROUTER_URL.'/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer '.AIAPI_OPENROUTER_KEY)
            && $payload['model'] === 'vendor/model-y'
            && $payload['stream'] === true
            && $payload['session_id'] === '7'
            && $payload['provider'] === ['zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true, 'sort' => 'throughput', 'max_price' => ['prompt' => '1', 'completion' => '2', 'request' => '0']]
            && $payload['tools'] === $wireTools
            // REQUIREMENT CHANGED: `parallel_tool_calls` is no longer sent, no provider declares it under `require_parameters`
            && ! array_key_exists('parallel_tool_calls', $payload)
            && $payload['max_tokens'] === 4096;
    });
});

it('sends no tools key when there are no tools', function () {
    agent_client_call(aiapi_text_body());

    Http::assertSent(fn (Request $request): bool => ! array_key_exists('tools', $request->data()));
});

it('assembles tool call fragments by index, concatenating the arguments only', function () {
    $body = aiapi_sse([
        ['choices' => [['delta' => ['tool_calls' => [['index' => 0, 'id' => 'call_a', 'function' => ['name' => 'list_records', 'arguments' => '{"dom']]]]]]],
        ['choices' => [['delta' => ['tool_calls' => [['index' => 1, 'id' => 'call_b', 'function' => ['name' => 'run_read_code', 'arguments' => '{"code":']]]]]]],
        ['choices' => [['delta' => ['tool_calls' => [['index' => 0, 'function' => ['name' => '', 'arguments' => 'ain":"x"}']]]]]]],
        ['choices' => [['delta' => ['tool_calls' => [['index' => 1, 'function' => ['arguments' => '"1"}']]]]]]],
        ['choices' => [['delta' => [], 'finish_reason' => 'tool_calls']]],
    ]);

    $result = agent_client_call($body);

    expect($result->finishReason)->toBe('tool_calls')
        ->and(array_map(fn ($call): array => ['id' => $call->id, 'name' => $call->name, 'arguments' => $call->arguments], $result->toolCalls))->toBe([
            ['id' => 'call_a', 'name' => 'list_records', 'arguments' => '{"domain":"x"}'],
            ['id' => 'call_b', 'name' => 'run_read_code', 'arguments' => '{"code":"1"}'],
        ]);
});

it('keeps the reasoning blocks exactly as they arrived, in order', function () {
    $first = ['type' => 'reasoning.encrypted', 'data' => 'abc', 'id' => 'r1', 'format' => 'x', 'index' => 0];
    $second = ['type' => 'reasoning.text', 'text' => 'thinking', 'signature' => 's', 'index' => 1];

    $result = agent_client_call(aiapi_tool_body('list_records', ['{}'], reasoningDetails: [$first, $second]));

    expect($result->providerState)->toBe(['reasoning_details' => [$first, $second]]);
});

it('fails as a broken stream on an error in the middle of a 200 stream, without leaking its text', function () {
    Log::spy();
    $body = aiapi_sse([
        ['choices' => [['delta' => ['content' => 'Ci']]]],
        ['error' => ['code' => 429, 'message' => 'SECRET PROVIDER TEXT', 'metadata' => ['error_type' => 'rate_limit_exceeded']], 'choices' => [['delta' => [], 'finish_reason' => 'error']]],
    ]);

    try {
        agent_client_call($body);
        $this->fail('expected an exception');
    } catch (ModelCallException $exception) {
        expect($exception->brokenStream)->toBeTrue()->and($exception->responseStarted)->toBeTrue()->and($exception->getMessage())->not->toContain('SECRET');
    }

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context = []): bool => ! str_contains(json_encode($context), 'SECRET'));
});

it('fails as a broken stream on finish_reason error, a stream cut before the end and malformed json', function (Closure $body) {
    try {
        agent_client_call($body());
        $this->fail('expected an exception');
    } catch (ModelCallException $exception) {
        expect($exception->kind)->toBe(ModelFailureKind::Outage)->and($exception->brokenStream)->toBeTrue();
    }
})->with([
    'finish_reason error' => [fn () => aiapi_sse([['choices' => [['delta' => [], 'finish_reason' => 'error']]]])],
    'cut stream' => [fn () => 'data: '.json_encode(['choices' => [['delta' => ['content' => 'Ci']]]])."\n\n"],
    'malformed json' => [fn () => "data: {not json\n\n"],
]);

it('fails as an outage that never got an answer on an HTTP error and on a connection error', function () {
    foreach ([fn () => agent_client_call('boom', 500), function () {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: timed out SECRET'));

        return app(OpenRouterAgentClient::class)->complete(agent_client_request());
    }] as $attempt) {
        try {
            $attempt();
            $this->fail('expected an exception');
        } catch (ModelCallException $exception) {
            expect($exception->kind)->toBe(ModelFailureKind::Outage)->and($exception->brokenStream)->toBeFalse()->and($exception->responseStarted)->toBeFalse()
                ->and($exception->getMessage())->not->toContain('SECRET');
        }
    }
});

it('tells the failures of the service apart by the HTTP status', function (int $status, ModelFailureKind $kind) {
    try {
        agent_client_call('', $status);
        $this->fail('expected an exception');
    } catch (ModelCallException $exception) {
        expect($exception->kind)->toBe($kind);
    }
})->with([
    '401' => [401, ModelFailureKind::KeyRejected],
    '403' => [403, ModelFailureKind::KeyRejected],
    '400' => [400, ModelFailureKind::BadRequest],
    '404' => [404, ModelFailureKind::BadRequest],
    '408' => [408, ModelFailureKind::Outage],
    '429' => [429, ModelFailureKind::Outage],
    '500' => [500, ModelFailureKind::Outage],
    '503' => [503, ModelFailureKind::Outage],
]);

it('declares the usage it saw when the stream breaks after the cost was reported', function () {
    $body = aiapi_sse([
        ['model' => 'model-x', 'choices' => [['delta' => ['content' => 'Ci']]]],
        ['error' => ['code' => 500], 'usage' => ['prompt_tokens' => 80, 'completion_tokens' => 2, 'cost' => 0.0003], 'choices' => [['delta' => [], 'finish_reason' => 'error']]],
    ]);

    try {
        agent_client_call($body);
        $this->fail('expected an exception');
    } catch (ModelCallException $exception) {
        expect($exception->usage->reportedCostUsd)->toBe('0.000300000000')->and($exception->usage->inputTokens)->toBe(80);
    }
});

it('moves to the next model when a 400 says the context is too long, and logs no text of the service (giro 2, F3-1)', function (string $message) {
    Log::spy();
    $body = json_encode(['error' => ['code' => 400, 'message' => $message]]);

    try {
        agent_client_call($body, 400);
        $this->fail('expected an exception');
    } catch (ModelCallException $exception) {
        expect($exception->kind)->toBe(ModelFailureKind::Outage);
    }

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context = []): bool => ! str_contains(json_encode($context), 'tokens'));
})->with([
    'context length' => ["This endpoint's maximum context length is 8192 tokens. However, you requested about 9000 tokens"],
    'too long' => ['The prompt is too long: 250000 tokens'],
]);

it('keeps a 400 for another reason as a request no model will accept (giro 2, F3-1)', function () {
    try {
        agent_client_call(json_encode(['error' => ['code' => 400, 'message' => 'Invalid tool schema']]), 400);
        $this->fail('expected an exception');
    } catch (ModelCallException $exception) {
        expect($exception->kind)->toBe(ModelFailureKind::BadRequest);
    }
});

it('reads the kind of an error in the middle of a 200 stream from its code (giro 2, F3-2)', function (int $code, ModelFailureKind $kind) {
    $body = aiapi_sse([['error' => ['code' => $code, 'message' => 'x'], 'choices' => [['delta' => [], 'finish_reason' => 'error']]]]);

    try {
        agent_client_call($body);
        $this->fail('expected an exception');
    } catch (ModelCallException $exception) {
        expect($exception->kind)->toBe($kind)->and($exception->brokenStream)->toBeTrue();
    }
})->with([
    '403 key' => [403, ModelFailureKind::KeyRejected],
    '400 request' => [400, ModelFailureKind::BadRequest],
    '502 outage' => [502, ModelFailureKind::Outage],
]);

it('counts the cache writes and never a negative or non-numeric counter (giro 2, F4-1, F4-2)', function () {
    $usage = OpenRouterUsage::normalize([
        'prompt_tokens' => -5, 'completion_tokens' => [1, 2],
        'prompt_tokens_details' => ['cached_tokens' => 40, 'cache_write_tokens' => 12],
    ]);

    expect($usage->cacheWriteTokens)->toBe(12)
        ->and($usage->inputTokens)->toBe(0)
        ->and($usage->outputTokens)->toBe(0)
        ->and($usage->cacheReadTokens)->toBe(40);
});
