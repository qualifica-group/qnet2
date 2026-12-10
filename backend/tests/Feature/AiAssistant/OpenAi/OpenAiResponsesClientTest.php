<?php

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Model\AttachmentPart;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Model\ToolCallPart;
use App\Services\AiAssistant\Model\ToolDefinition;
use App\Services\AiAssistant\Model\ToolResultPart;
use App\Services\AiAssistant\OpenAi\OpenAiResponsesClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

const OAI_KEY = 'sk-fake-openai-key-4242';
const OAI_URL = 'https://openai.test/v1/responses';

function oai_client(?string $key = OAI_KEY): OpenAiResponsesClient
{
    $keys = new class($key) implements ApiKeySource
    {
        public function __construct(private ?string $key) {}

        public function keyFor(AiService $service): ?string
        {
            return $service === AiService::OpenAi ? $this->key : null;
        }
    };

    return new OpenAiResponsesClient($keys, 'https://openai.test/v1');
}

function oai_sse(array $events): string
{
    $body = '';
    foreach ($events as $event) {
        $body .= 'event: '.$event['type']."\ndata: ".json_encode($event)."\n\n";
    }

    return $body;
}

function oai_fake(array $events, int $status = 200): void
{
    Http::swap(new Factory);
    Http::fake([OAI_URL => Http::response(oai_sse($events), $status, ['Content-Type' => 'text/event-stream'])]);
}

function oai_completed(array $usage = [], string $status = 'completed', array $extra = []): array
{
    return ['type' => 'response.'.$status, 'response' => $extra + [
        'status' => $status,
        'model' => 'gpt-6.1-terra-2026-10-01',
        'usage' => $usage + [
            'input_tokens' => 1200, 'output_tokens' => 300,
            'input_tokens_details' => ['cached_tokens' => 1000, 'cache_write_tokens' => 50],
            'output_tokens_details' => ['reasoning_tokens' => 120],
        ],
    ]];
}

function oai_request(array $messages = [], array $overrides = []): ModelRequest
{
    return new ModelRequest(
        modelId: $overrides['modelId'] ?? 'gpt-6.1-terra',
        system: 'SYSTEM TEXT',
        messages: $messages ?: [NeutralMessage::user('ciao')],
        tools: $overrides['tools'] ?? [],
        maxOutputTokens: 4096,
        timeoutSeconds: $overrides['timeout'] ?? 120,
        connectTimeoutSeconds: $overrides['connectTimeout'] ?? 10,
        reasoningEffort: $overrides['effort'] ?? null,
    );
}

function oai_sent(): Request
{
    return Http::recorded()->last()[0];
}

function oai_call_event(string $callId, string $name, string $arguments): array
{
    return ['type' => 'response.output_item.done', 'output_index' => 0, 'item' => [
        'id' => 'fc_1', 'type' => 'function_call', 'call_id' => $callId, 'name' => $name, 'arguments' => $arguments,
    ]];
}

it('streams the text, reports it fragment by fragment and normalises the usage', function () {
    oai_fake([
        ['type' => 'response.created', 'response' => ['status' => 'in_progress']],
        ['type' => 'response.output_text.delta', 'item_id' => 'msg_1', 'output_index' => 0, 'delta' => 'Ciao '],
        ['type' => 'response.output_text.delta', 'item_id' => 'msg_1', 'output_index' => 0, 'delta' => 'mondo'],
        oai_completed(),
    ]);
    $fragments = [];

    $response = oai_client()->complete(oai_request(), function (string $fragment) use (&$fragments): void {
        $fragments[] = $fragment;
    });

    expect($fragments)->toBe(['Ciao ', 'mondo'])
        ->and($response->text)->toBe('Ciao mondo')
        ->and($response->toolCalls)->toBe([])
        ->and($response->finishReason)->toBe('stop')
        ->and($response->model)->toBe('gpt-6.1-terra-2026-10-01')
        ->and($response->usage->inputTokens)->toBe(1200)
        ->and($response->usage->outputTokens)->toBe(300)
        ->and($response->usage->cacheReadTokens)->toBe(1000)
        ->and($response->usage->cacheWriteTokens)->toBe(50)
        ->and($response->usage->reasoningTokens)->toBe(120)
        ->and($response->usage->reportedCostUsd)->toBeNull();
});

it('sends the request to the Responses API: key, instructions, stateless, no stored data', function () {
    oai_fake([oai_completed()]);

    oai_client()->complete(oai_request());

    $sent = oai_sent();
    expect($sent->url())->toBe(OAI_URL)
        ->and($sent->header('Authorization'))->toBe(['Bearer '.OAI_KEY])
        ->and($sent['model'])->toBe('gpt-6.1-terra')
        ->and($sent['instructions'])->toBe('SYSTEM TEXT')
        ->and($sent['stream'])->toBeTrue()
        ->and($sent['store'])->toBeFalse()
        ->and($sent['max_output_tokens'])->toBe(4096)
        ->and($sent['input'])->toBe([['role' => 'user', 'content' => [['type' => 'input_text', 'text' => 'ciao']]]])
        ->and(isset($sent['tools']))->toBeFalse()
        ->and(isset($sent['reasoning']))->toBeFalse();
});

it('offers the tools as function tools and returns the function call of the model', function () {
    oai_fake([
        oai_call_event('call_9', 'search_operations', '{"query":"clienti"}'),
        oai_completed(),
    ]);
    $tool = new ToolDefinition('search_operations', 'Cerca', ['type' => 'object', 'properties' => ['query' => ['type' => 'string']]]);

    $response = oai_client()->complete(oai_request(overrides: ['tools' => [$tool]]));

    expect(oai_sent()['tools'])->toBe([[
        'type' => 'function', 'name' => 'search_operations', 'description' => 'Cerca',
        'parameters' => ['type' => 'object', 'properties' => ['query' => ['type' => 'string']]], 'strict' => false,
    ]])->and(oai_sent()['parallel_tool_calls'])->toBeFalse()
        ->and($response->finishReason)->toBe('tool_calls')
        ->and($response->toolCalls)->toHaveCount(1)
        ->and($response->toolCalls[0]->id)->toBe('call_9')
        ->and($response->toolCalls[0]->name)->toBe('search_operations')
        ->and($response->toolCalls[0]->arguments)->toBe('{"query":"clienti"}');
});

it('sends the reasoning effort and asks for encrypted reasoning only when a level is set', function () {
    oai_fake([oai_completed()]);
    oai_client()->complete(oai_request(overrides: ['effort' => 'high']));

    expect(oai_sent()['reasoning'])->toBe(['effort' => 'high'])
        ->and(oai_sent()['include'])->toBe(['reasoning.encrypted_content']);
});

it('puts tool results before the user text and replays the assistant call', function () {
    oai_fake([oai_completed()]);
    $messages = [
        NeutralMessage::user('trova i clienti'),
        new NeutralMessage(NeutralRole::Assistant, [new TextPart('Cerco.'), new ToolCallPart('call_1', 'search_operations', '{"query":"x"}')]),
        new NeutralMessage(NeutralRole::User, [new ToolResultPart('call_1', '{"rows":3}'), new TextPart('grazie')]),
    ];

    oai_client()->complete(oai_request($messages));

    expect(oai_sent()['input'])->toBe([
        ['role' => 'user', 'content' => [['type' => 'input_text', 'text' => 'trova i clienti']]],
        ['role' => 'assistant', 'content' => 'Cerco.'],
        ['type' => 'function_call', 'call_id' => 'call_1', 'name' => 'search_operations', 'arguments' => '{"query":"x"}'],
        ['type' => 'function_call_output', 'call_id' => 'call_1', 'output' => '{"rows":3}'],
        ['role' => 'user', 'content' => [['type' => 'input_text', 'text' => 'grazie']]],
    ]);
});

it('does not crash on arguments that are not a JSON object: the call goes back as an empty object', function (string $arguments) {
    oai_fake([oai_completed()]);
    $messages = [
        NeutralMessage::user('x'),
        new NeutralMessage(NeutralRole::Assistant, [new ToolCallPart('call_1', 'run_read_code', $arguments)]),
        new NeutralMessage(NeutralRole::User, [new ToolResultPart('call_1', 'Argomenti non validi.', true)]),
    ];

    oai_client()->complete(oai_request($messages));

    expect(oai_sent()['input'][1]['arguments'])->toBe('{}')
        ->and(oai_sent()['input'][2])->toBe(['type' => 'function_call_output', 'call_id' => 'call_1', 'output' => 'Argomenti non validi.']);
})->with(['truncated' => '{"code":', 'list' => '[1,2]', 'empty' => '', 'scalar' => '"text"']);

it('returns malformed arguments of the model as they are, for the turn to turn into a tool error', function () {
    oai_fake([oai_call_event('call_2', 'run_read_code', '{"code":'), oai_completed()]);

    $response = oai_client()->complete(oai_request());

    expect($response->toolCalls[0]->arguments)->toBe('{"code":');
});

it('sends images as input_image and documents as input_file, in base64 data URLs', function () {
    oai_fake([oai_completed()]);
    $message = new NeutralMessage(NeutralRole::User, [
        new AttachmentPart(ModelInput::Image, 'image/png', 'foto.png', 'QUJD'),
        new AttachmentPart(ModelInput::Document, 'application/pdf', 'offerta.pdf', 'REVG'),
        new TextPart('leggi'),
    ]);

    oai_client()->complete(oai_request([$message]));

    expect(oai_sent()['input'])->toBe([['role' => 'user', 'content' => [
        ['type' => 'input_image', 'image_url' => 'data:image/png;base64,QUJD'],
        ['type' => 'input_file', 'filename' => 'offerta.pdf', 'file_data' => 'data:application/pdf;base64,REVG'],
        ['type' => 'input_text', 'text' => 'leggi'],
    ]]]);
});

it('refuses audio before any request: the Responses API does not take it', function () {
    Http::fake();
    $message = new NeutralMessage(NeutralRole::User, [new AttachmentPart(ModelInput::Audio, 'audio/mpeg', 'a.mp3', 'QQ==')]);

    expect(fn () => oai_client()->complete(oai_request([$message])))
        ->toThrow(fn (ModelCallException $e) => $e->kind === ModelFailureKind::BadRequest);
    Http::assertNothingSent();
});

it('keeps the output items of the call and sends them back, reasoning included', function () {
    $reasoning = ['id' => 'rs_1', 'type' => 'reasoning', 'summary' => [], 'encrypted_content' => 'ENC=='];
    oai_fake([
        ['type' => 'response.output_item.done', 'output_index' => 0, 'item' => $reasoning],
        oai_call_event('call_5', 'search_operations', '{}'),
        oai_completed(),
    ]);
    $first = oai_client()->complete(oai_request(overrides: ['effort' => 'medium']));

    oai_fake([oai_completed()]);
    oai_client()->complete(oai_request([
        NeutralMessage::user('x'),
        new NeutralMessage(NeutralRole::Assistant, $first->toolCalls, $first->providerState),
        new NeutralMessage(NeutralRole::User, [new ToolResultPart('call_5', 'ok')]),
    ]));

    expect(oai_sent()['input'][1])->toBe($reasoning)
        ->and(oai_sent()['input'][2]['call_id'])->toBe('call_5')
        ->and(oai_sent()['input'][2]['id'])->toBe('fc_1')
        ->and(oai_sent()['input'][3]['type'])->toBe('function_call_output');
});

it('drops a reasoning item without encrypted content and the ids that pointed to it', function () {
    oai_fake([
        ['type' => 'response.output_item.done', 'output_index' => 0, 'item' => ['id' => 'rs_1', 'type' => 'reasoning', 'summary' => []]],
        oai_call_event('call_5', 'search_operations', '{}'),
        oai_completed(),
    ]);
    $first = oai_client()->complete(oai_request());

    oai_fake([oai_completed()]);
    oai_client()->complete(oai_request([
        NeutralMessage::user('x'),
        new NeutralMessage(NeutralRole::Assistant, $first->toolCalls, $first->providerState),
    ]));

    expect(oai_sent()['input'][1])->toBe(['type' => 'function_call', 'call_id' => 'call_5', 'name' => 'search_operations', 'arguments' => '{}']);
});

it('maps an incomplete response to its finish reason and keeps the usage', function () {
    oai_fake([
        ['type' => 'response.output_text.delta', 'delta' => 'Mezza'],
        oai_completed([], 'incomplete', ['incomplete_details' => ['reason' => 'max_output_tokens']]),
    ]);

    $response = oai_client()->complete(oai_request());

    expect($response->finishReason)->toBe('length')->and($response->text)->toBe('Mezza')->and($response->usage->outputTokens)->toBe(300);
});

it('maps refusals of the service to the kinds of the chain of fallbacks', function (int $status, array $body, ModelFailureKind $kind) {
    Http::fake([OAI_URL => Http::response($body, $status)]);

    try {
        oai_client()->complete(oai_request());
        $this->fail('Expected ModelCallException');
    } catch (ModelCallException $exception) {
        expect($exception->kind)->toBe($kind)->and($exception->getMessage())->not->toContain(OAI_KEY);
    }
})->with([
    '401 key' => [401, ['error' => ['code' => 'invalid_api_key']], ModelFailureKind::KeyRejected],
    '403 key' => [403, ['error' => ['code' => 'forbidden']], ModelFailureKind::KeyRejected],
    '429 limit' => [429, ['error' => ['code' => 'rate_limit_exceeded']], ModelFailureKind::Outage],
    '408 timeout' => [408, [], ModelFailureKind::Outage],
    '500 server' => [500, ['error' => ['code' => 'server_error']], ModelFailureKind::Outage],
    '503 down' => [503, [], ModelFailureKind::Outage],
    '400 context' => [400, ['error' => ['code' => 'context_length_exceeded']], ModelFailureKind::Outage],
    '400 other' => [400, ['error' => ['code' => 'invalid_prompt']], ModelFailureKind::BadRequest],
    '404 model' => [404, ['error' => ['code' => 'model_not_found']], ModelFailureKind::BadRequest],
]);

it('maps errors in the middle of a 200 stream and a stream cut short', function (array $events, ModelFailureKind $kind) {
    oai_fake($events);

    expect(fn () => oai_client()->complete(oai_request()))
        ->toThrow(fn (ModelCallException $e) => $e->kind === $kind);
})->with([
    'failed server' => [[['type' => 'response.failed', 'response' => ['error' => ['code' => 'server_error', 'message' => 'x']]]], ModelFailureKind::Outage],
    'error event key' => [[['type' => 'error', 'code' => 'invalid_api_key', 'message' => 'x']], ModelFailureKind::KeyRejected],
    'cut short' => [[['type' => 'response.output_text.delta', 'delta' => 'a']], ModelFailureKind::Outage],
]);

it('ends with a key error and sends nothing when no key is saved', function () {
    Http::fake();

    expect(fn () => oai_client(null)->complete(oai_request()))
        ->toThrow(fn (ModelCallException $e) => $e->kind === ModelFailureKind::KeyRejected);
    Http::assertNothingSent();
});

it('treats a connection failure as an outage', function () {
    Http::fake([OAI_URL => fn () => throw new ConnectionException('boom')]);

    expect(fn () => oai_client()->complete(oai_request()))
        ->toThrow(fn (ModelCallException $e) => $e->kind === ModelFailureKind::Outage);
});

it('never puts the key in a log line', function () {
    Http::fake([OAI_URL => Http::response([], 500)]);
    Log::spy();

    try {
        oai_client()->complete(oai_request());
    } catch (ModelCallException) {
    }

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context = []) => ! str_contains(json_encode($context), OAI_KEY));
});

it('tells a call that never got an answer from one that began and broke, with the usage declared so far', function () {
    oai_fake([['type' => 'response.output_text.delta', 'delta' => 'a'], ['type' => 'response.failed', 'response' => ['error' => ['code' => 'server_error'], 'usage' => ['input_tokens' => 700, 'output_tokens' => 20]]]]);
    $broken = null;
    try {
        oai_client()->complete(oai_request());
    } catch (ModelCallException $e) {
        $broken = $e;
    }
    expect($broken->responseStarted)->toBeTrue()
        ->and($broken->brokenStream)->toBeTrue()
        ->and($broken->usage->inputTokens)->toBe(700)
        ->and($broken->usage->outputTokens)->toBe(20);

    Http::swap(new Factory);
    Http::fake([OAI_URL => Http::response([], 503)]);
    $refused = null;
    try {
        oai_client()->complete(oai_request());
    } catch (ModelCallException $e) {
        $refused = $e;
    }
    expect($refused->responseStarted)->toBeFalse()->and($refused->brokenStream)->toBeFalse();
});

it('does not move to the next model on a 409: it is a refusal of the request (giro 2, F2-5)', function () {
    Http::fake([OAI_URL => Http::response(['error' => ['code' => 'conflict']], 409)]);

    try {
        oai_client()->complete(oai_request());
        $this->fail('Expected ModelCallException');
    } catch (ModelCallException $exception) {
        expect($exception->kind)->toBe(ModelFailureKind::BadRequest);
    }
});

it('keeps the text of a refusal of the model (giro 2, F3-3)', function () {
    oai_fake([
        ['type' => 'response.refusal.delta', 'item_id' => 'msg_1', 'delta' => 'Non posso '],
        ['type' => 'response.refusal.delta', 'item_id' => 'msg_1', 'delta' => 'farlo.'],
        oai_completed(),
    ]);
    $fragments = [];

    $response = oai_client()->complete(oai_request(), function (string $fragment) use (&$fragments): void {
        $fragments[] = $fragment;
    });

    expect($response->text)->toBe('Non posso farlo.')->and($fragments)->toBe(['Non posso ', 'farlo.']);
});

it('does not pass an attachment the service cannot read to the next model (giro 2, F3-4)', function (string $code) {
    oai_fake([['type' => 'response.failed', 'response' => ['error' => ['code' => $code, 'message' => 'x']]]]);

    try {
        oai_client()->complete(oai_request());
        $this->fail('Expected ModelCallException');
    } catch (ModelCallException $exception) {
        expect($exception->kind)->toBe(ModelFailureKind::BadRequest);
    }
})->with(['invalid_image', 'invalid_image_format', 'invalid_base64_image', 'image_too_large', 'image_parse_error', 'unsupported_image_media_type', 'empty_image_file']);

it('passes an image refused by content policy to the next model: another service may take it', function () {
    oai_fake([['type' => 'response.failed', 'response' => ['error' => ['code' => 'image_content_policy_violation', 'message' => 'x']]]]);

    try {
        oai_client()->complete(oai_request());
        $this->fail('Expected ModelCallException');
    } catch (ModelCallException $exception) {
        expect($exception->kind)->toBe(ModelFailureKind::Outage);
    }
});

it('turns a function call without arguments into arguments that are not an object, for the turn to refuse (giro 2, F3-5)', function () {
    oai_fake([['type' => 'response.output_item.done', 'item' => ['id' => 'fc_1', 'type' => 'function_call', 'call_id' => 'call_9', 'name' => 'run_read_code']], oai_completed()]);

    $response = oai_client()->complete(oai_request());

    // An empty string would be read as `{}` by the turn and run.
    expect($response->toolCalls[0]->arguments)->not->toBe('')
        ->and(json_decode($response->toolCalls[0]->arguments))->not->toBeInstanceOf(stdClass::class);
});
