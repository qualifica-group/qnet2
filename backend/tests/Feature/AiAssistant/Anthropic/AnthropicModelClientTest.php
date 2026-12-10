<?php

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Model\AttachmentPart;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Model\ToolCallPart;
use App\Services\AiAssistant\Model\ToolDefinition;
use App\Services\AiAssistant\Model\ToolResultPart;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

require_once __DIR__.'/AnthropicTestHelpers.php';

beforeEach(function () {
    Cache::flush();
    config(['ai-assistant.timeout_seconds' => 5, 'ai-assistant.connect_timeout_seconds' => 2, 'ai-assistant.settings.models_cache_seconds' => 300]);
});

it('streams a text answer, normalises the usage and sends the stable prefix with a cache breakpoint', function () {
    anthropic_fake(anthropic_stream(
        [[['type' => 'text', 'text' => ''], [['type' => 'text_delta', 'text' => 'Cia'], ['type' => 'text_delta', 'text' => 'o']]]],
        'end_turn',
        ['input_tokens' => 20, 'cache_read_input_tokens' => 1800, 'cache_creation_input_tokens' => 200, 'output_tokens' => 1],
    ));
    $fragments = [];

    $response = anthropic_client()->complete(anthropic_request(), function (string $t) use (&$fragments) {
        $fragments[] = $t;
    });

    expect($fragments)->toBe(['Cia', 'o'])
        ->and($response->text)->toBe('Ciao')
        ->and($response->toolCalls)->toBe([])
        ->and($response->finishReason)->toBe('stop')
        ->and($response->model)->toBe('claude-opus-5-5')
        ->and($response->usage->inputTokens)->toBe(2020)
        ->and($response->usage->cacheReadTokens)->toBe(1800)
        ->and($response->usage->cacheWriteTokens)->toBe(200)
        ->and($response->usage->outputTokens)->toBe(15)
        ->and($response->usage->reportedCostUsd)->toBeNull()
        ->and(anthropic_client()->service())->toBe(AiService::Anthropic);

    [$data, $request] = anthropic_sent();
    expect($request->hasHeader('x-api-key', ANTHROPIC_TEST_KEY))->toBeTrue()
        ->and($request->hasHeader('anthropic-version'))->toBeTrue()
        ->and($data['stream'])->toBeTrue()
        ->and($data['model'])->toBe('claude-opus-5-5')
        ->and($data['max_tokens'])->toBe(4096)
        ->and($data['system'])->toBe([['type' => 'text', 'text' => 'SYSTEM PREFIX', 'cache_control' => ['type' => 'ephemeral']]])
        ->and($data['messages'])->toBe([['role' => 'user', 'content' => [['type' => 'text', 'text' => 'Ciao']]]])
        ->and($data)->not->toHaveKeys(['tools', 'tool_choice', 'output_config', 'thinking', 'temperature']);
});

it('assembles tool calls from partial json and offers the tools in the given order, one call at a time', function () {
    anthropic_fake(anthropic_stream([
        [['type' => 'text', 'text' => ''], [['type' => 'text_delta', 'text' => 'Cerco.']]],
        [['type' => 'tool_use', 'id' => 'toolu_A', 'name' => 'search_operations', 'input' => (object) []], [
            ['type' => 'input_json_delta', 'partial_json' => ''],
            ['type' => 'input_json_delta', 'partial_json' => '{"query": "clie'],
            ['type' => 'input_json_delta', 'partial_json' => 'nti"}'],
        ]],
        [['type' => 'tool_use', 'id' => 'toolu_B', 'name' => 'list_records', 'input' => (object) []], []],
    ], 'tool_use'));

    $response = anthropic_client()->complete(anthropic_request([], ['tools' => [
        new ToolDefinition('search_operations', 'Search', ['type' => 'object', 'properties' => ['query' => ['type' => 'string']]]),
        new ToolDefinition('list_records', 'List', ['type' => 'object', 'properties' => []]),
    ]]));

    expect($response->finishReason)->toBe('tool_calls')
        ->and($response->text)->toBe('Cerco.')
        ->and($response->toolCalls)->toHaveCount(2)
        ->and($response->toolCalls[0]->id)->toBe('toolu_A')
        ->and($response->toolCalls[0]->arguments)->toBe('{"query": "clienti"}')
        ->and($response->toolCalls[1]->arguments)->toBe('{}');

    [$data, $request] = anthropic_sent();
    expect(array_column($data['tools'], 'name'))->toBe(['search_operations', 'list_records'])
        ->and($data['tools'][0])->toHaveKeys(['name', 'description', 'input_schema'])
        ->and($data['tool_choice'])->toBe(['type' => 'auto', 'disable_parallel_tool_use' => true])
        ->and($request->body())->toContain('"properties":{}');
});

it('sends the history with one result per call before the text, errors flagged, files before the text', function () {
    anthropic_fake(anthropic_text_stream());
    $messages = [
        NeutralMessage::user('Quanti clienti?'),
        new NeutralMessage(NeutralRole::Assistant, [new TextPart('Guardo.'), new ToolCallPart('toolu_A', 'search_operations', '{"query":"x"}'), new ToolCallPart('toolu_B', 'list_records', '')]),
        new NeutralMessage(NeutralRole::User, [
            new TextPart('Ecco un file'),
            new AttachmentPart(ModelInput::Image, 'image/png', 'a.png', 'QUJD'),
            new AttachmentPart(ModelInput::Document, 'application/pdf', 'b.pdf', 'REVG'),
            new ToolResultPart('toolu_A', '{"rows":3}'),
        ]),
    ];

    anthropic_client()->complete(anthropic_request($messages));

    [$data] = anthropic_sent();
    expect($data['messages'])->toHaveCount(3);
    expect($data['messages'][1])->toBe(['role' => 'assistant', 'content' => [
        ['type' => 'text', 'text' => 'Guardo.'],
        ['type' => 'tool_use', 'id' => 'toolu_A', 'name' => 'search_operations', 'input' => ['query' => 'x']],
        ['type' => 'tool_use', 'id' => 'toolu_B', 'name' => 'list_records', 'input' => []],
    ]]);
    expect($data['messages'][2]['content'])->toBe([
        ['type' => 'tool_result', 'tool_use_id' => 'toolu_A', 'content' => '{"rows":3}'],
        ['type' => 'tool_result', 'tool_use_id' => 'toolu_B', 'content' => 'tool_result_missing', 'is_error' => true],
        ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => 'image/png', 'data' => 'QUJD']],
        ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => 'REVG']],
        ['type' => 'text', 'text' => 'Ecco un file'],
    ]);
});

it('flags a failed tool result and closes a history that ends on tool calls', function () {
    anthropic_fake(anthropic_text_stream());
    $messages = [
        NeutralMessage::user('Ciao'),
        new NeutralMessage(NeutralRole::Assistant, [new ToolCallPart('toolu_A', 'search_operations', '{}')]),
        new NeutralMessage(NeutralRole::User, [new ToolResultPart('toolu_A', 'boom', isError: true), new ToolResultPart('toolu_ORPHAN', 'x')]),
        new NeutralMessage(NeutralRole::Assistant, [new ToolCallPart('toolu_C', 'list_records', '{}')]),
    ];

    anthropic_client()->complete(anthropic_request($messages));

    [$data] = anthropic_sent();
    expect($data['messages'][2]['content'])->toBe([['type' => 'tool_result', 'tool_use_id' => 'toolu_A', 'content' => 'boom', 'is_error' => true]])
        ->and($data['messages'][4])->toBe(['role' => 'user', 'content' => [['type' => 'tool_result', 'tool_use_id' => 'toolu_C', 'content' => 'tool_result_missing', 'is_error' => true]]]);
});

it('sends the level and adaptive thinking only where the model declares them', function (string $model, ?string $effort, array $expected) {
    anthropic_fake(anthropic_text_stream());

    anthropic_client()->complete(anthropic_request([], ['modelId' => $model, 'reasoningEffort' => $effort]));

    [$data] = anthropic_sent();
    expect($data['output_config'] ?? null)->toBe($expected['output_config'] ?? null)
        ->and($data['thinking'] ?? null)->toBe($expected['thinking'] ?? null);
})->with([
    'level on a model that has it' => ['claude-opus-5-5', 'xhigh', ['output_config' => ['effort' => 'xhigh'], 'thinking' => ['type' => 'adaptive']]],
    'no level chosen' => ['claude-opus-5-5', null, []],
    'level the model lacks' => ['claude-old', 'max', ['thinking' => ['type' => 'adaptive']]],
    'model without effort nor adaptive' => ['claude-haiku-4-5', 'high', []],
    'model unknown to the catalog' => ['claude-unlisted', 'high', []],
]);

it('sends the assistant message back as the service sent it: the order of the blocks, each text apart', function () {
    anthropic_fake([anthropic_stream([
        [['type' => 'thinking', 'thinking' => '', 'signature' => ''], [['type' => 'thinking_delta', 'thinking' => 'Pen'], ['type' => 'thinking_delta', 'thinking' => 'so'], ['type' => 'signature_delta', 'signature' => 'SIG1==']]],
        [['type' => 'text', 'text' => ''], [['type' => 'text_delta', 'text' => 'Cerco.']]],
        [['type' => 'redacted_thinking', 'data' => 'OPAQUE'], []],
        [['type' => 'thinking', 'thinking' => '', 'signature' => ''], [['type' => 'signature_delta', 'signature' => 'SIG2==']]],
        [['type' => 'tool_use', 'id' => 'toolu_A', 'name' => 'list_records', 'input' => (object) []], [['type' => 'input_json_delta', 'partial_json' => '{"module":"leads"}']]],
        [['type' => 'text', 'text' => ''], [['type' => 'text_delta', 'text' => 'Poi.']]],
        [['type' => 'tool_use', 'id' => 'toolu_B', 'name' => 'list_records', 'input' => (object) []], [['type' => 'input_json_delta', 'partial_json' => '{"module":"tasks"}']]],
    ], 'tool_use'), anthropic_text_stream()]);

    $response = anthropic_client()->complete(anthropic_request());

    expect($response->text)->toBe('Cerco.Poi.');

    $history = [
        NeutralMessage::user('Ciao'),
        new NeutralMessage(NeutralRole::Assistant, [new TextPart($response->text), ...$response->toolCalls], $response->providerState),
        new NeutralMessage(NeutralRole::User, [new ToolResultPart('toolu_A', 'r'), new ToolResultPart('toolu_B', 'r')]),
        new NeutralMessage(NeutralRole::Assistant, [new TextPart('Altro')], ['openrouter' => ['reasoning' => 'not mine']]),
    ];
    anthropic_client()->complete(anthropic_request($history));

    $sent = json_decode(Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/v1/messages'))->last()[0]->body(), true);
    expect($sent['messages'][1]['content'])->toBe([
        ['type' => 'thinking', 'thinking' => 'Penso', 'signature' => 'SIG1=='],
        ['type' => 'text', 'text' => 'Cerco.'],
        ['type' => 'redacted_thinking', 'data' => 'OPAQUE'],
        ['type' => 'thinking', 'thinking' => '', 'signature' => 'SIG2=='],
        ['type' => 'tool_use', 'id' => 'toolu_A', 'name' => 'list_records', 'input' => ['module' => 'leads']],
        ['type' => 'text', 'text' => 'Poi.'],
        ['type' => 'tool_use', 'id' => 'toolu_B', 'name' => 'list_records', 'input' => ['module' => 'tasks']],
    ])->and($sent['messages'][3]['content'])->toBe([['type' => 'text', 'text' => 'Altro']]);
});

it('keeps a call with no arguments an object after the state of the turn is saved and read back', function () {
    anthropic_fake([anthropic_stream([
        [['type' => 'thinking', 'thinking' => '', 'signature' => ''], [['type' => 'signature_delta', 'signature' => 'SIG==']]],
        [['type' => 'tool_use', 'id' => 'toolu_A', 'name' => 'list_records', 'input' => (object) []], [['type' => 'input_json_delta', 'partial_json' => '{}']]],
    ], 'tool_use'), anthropic_text_stream()]);

    $response = anthropic_client()->complete(anthropic_request());
    $saved = json_decode(json_encode($response->providerState), true);

    anthropic_client()->complete(anthropic_request([
        NeutralMessage::user('Ciao'),
        new NeutralMessage(NeutralRole::Assistant, $response->toolCalls, $saved),
        new NeutralMessage(NeutralRole::User, [new ToolResultPart('toolu_A', 'r')]),
    ]));

    $body = Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/v1/messages'))->last()[0]->body();
    expect($body)->toContain('{"type":"tool_use","id":"toolu_A","name":"list_records","input":{}}')
        ->and(json_decode($body, true)['messages'][1]['content'][0])->toBe(['type' => 'thinking', 'thinking' => '', 'signature' => 'SIG==']);
});

it('maps every failure to the class of the chain of fallbacks without leaking the key or the body', function (int $status, ?string $type, string $message, ModelFailureKind $kind) {
    Log::spy();
    anthropic_fake(json_encode(['type' => 'error', 'error' => ['type' => $type, 'message' => $message.' '.ANTHROPIC_TEST_KEY], 'request_id' => 'req_1']), $status);

    try {
        anthropic_client()->complete(anthropic_request());
        $this->fail('expected a failure');
    } catch (ModelCallException $e) {
        expect($e->kind)->toBe($kind)->and($e->getMessage())->not->toContain(ANTHROPIC_TEST_KEY)->and($e->getMessage())->not->toContain($message);
    }
})->with([
    'overloaded' => [529, 'overloaded_error', 'Overloaded', ModelFailureKind::Outage],
    'rate limit' => [429, 'rate_limit_error', 'Slow down', ModelFailureKind::Outage],
    'server' => [500, 'api_error', 'Oops', ModelFailureKind::Outage],
    'timeout' => [504, 'timeout_error', 'Timed out', ModelFailureKind::Outage],
    'too big' => [413, 'request_too_large', 'Too big', ModelFailureKind::Outage],
    'context too long' => [400, 'invalid_request_error', 'prompt is too long: 300000 tokens > 200000 maximum', ModelFailureKind::Outage],
    'key refused' => [401, 'authentication_error', 'invalid x-api-key', ModelFailureKind::KeyRejected],
    'forbidden' => [403, 'permission_error', 'nope', ModelFailureKind::KeyRejected],
    'bad request' => [400, 'invalid_request_error', 'messages.0: bad', ModelFailureKind::BadRequest],
    'billing' => [402, 'billing_error', 'credit', ModelFailureKind::BadRequest],
    'not found' => [404, 'not_found_error', 'model', ModelFailureKind::BadRequest],
]);

it('fails on an error event in the middle of the stream and on a stream that stops early', function (string $body, ModelFailureKind $kind) {
    anthropic_fake($body);

    expect(fn () => anthropic_client()->complete(anthropic_request()))
        ->toThrow(fn (ModelCallException $e) => $e->kind === $kind);
})->with([
    'overloaded in the stream' => [anthropic_sse([['type' => 'message_start', 'message' => ['model' => 'm', 'usage' => ['input_tokens' => 1]]], ['type' => 'error', 'error' => ['type' => 'overloaded_error', 'message' => 'Overloaded']]]), ModelFailureKind::Outage],
    'refused key in the stream' => [anthropic_sse([['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'x']]]), ModelFailureKind::KeyRejected],
    'cut before message_stop' => [anthropic_sse([['type' => 'message_start', 'message' => ['model' => 'm', 'usage' => ['input_tokens' => 1]]]]), ModelFailureKind::Outage],
]);

it('treats a missing key as a refused key and a network failure as an outage, calling nothing without a key', function () {
    anthropic_fake(anthropic_text_stream());

    expect(fn () => anthropic_client(null)->complete(anthropic_request()))
        ->toThrow(fn (ModelCallException $e) => $e->kind === ModelFailureKind::KeyRejected);
    Http::assertNothingSent();

    Http::fake(['anthropic.test/*' => fn () => throw new ConnectionException('cURL error 28')]);
    expect(fn () => anthropic_client()->complete(anthropic_request()))
        ->toThrow(fn (ModelCallException $e) => $e->kind === ModelFailureKind::Outage);
});

it('reports a refusal and a cut by length with their own finish reason', function (string $stop, string $finish) {
    anthropic_fake(anthropic_stream([[['type' => 'text', 'text' => ''], [['type' => 'text_delta', 'text' => 'x']]]], $stop));

    expect(anthropic_client()->complete(anthropic_request())->finishReason)->toBe($finish);
})->with([['max_tokens', 'length'], ['refusal', 'refusal'], ['pause_turn', 'pause_turn']]);

it('reports a stream that began and broke as started and broken, with the usage declared so far', function () {
    anthropic_fake(anthropic_sse([
        ['type' => 'message_start', 'message' => ['model' => 'm', 'usage' => ['input_tokens' => 10, 'cache_read_input_tokens' => 90, 'output_tokens' => 1]]],
        ['type' => 'error', 'error' => ['type' => 'overloaded_error', 'message' => 'Overloaded']],
    ]));
    $broken = null;
    try {
        anthropic_client()->complete(anthropic_request());
    } catch (ModelCallException $e) {
        $broken = $e;
    }
    expect($broken->responseStarted)->toBeTrue()
        ->and($broken->brokenStream)->toBeTrue()
        ->and($broken->usage->inputTokens)->toBe(100)
        ->and($broken->usage->cacheReadTokens)->toBe(90);

    Http::swap(new Factory);
    anthropic_fake('{"type":"error","error":{"type":"overloaded_error","message":"x"}}', 529);
    $refused = null;
    try {
        anthropic_client()->complete(anthropic_request());
    } catch (ModelCallException $e) {
        $refused = $e;
    }
    expect($refused->responseStarted)->toBeFalse()->and($refused->brokenStream)->toBeFalse();
});

it('logs that the capabilities are unknown when the catalog does not answer, and still calls the model (giro 2, F1-3)', function () {
    Http::fake([
        'anthropic.test/v1/models*' => Http::response([], 500),
        'anthropic.test/v1/messages' => Http::response(anthropic_text_stream(), 200, ['Content-Type' => 'text/event-stream']),
    ]);
    Log::spy();

    anthropic_client()->complete(anthropic_request());

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context = []): bool => ($context['reason'] ?? null) === 'catalog_unavailable' && ! str_contains(json_encode($context), ANTHROPIC_TEST_KEY));
});

it('does not run a tool call cut by max_tokens: its arguments go back as invalid (giro 2, F2-7)', function () {
    anthropic_fake(anthropic_stream([[['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'search_operations', 'input' => []], []]], 'max_tokens'));

    $response = anthropic_client()->complete(anthropic_request());

    expect($response->finishReason)->toBe('length')
        ->and(json_decode($response->toolCalls[0]->arguments))->not->toBeInstanceOf(stdClass::class);
});
