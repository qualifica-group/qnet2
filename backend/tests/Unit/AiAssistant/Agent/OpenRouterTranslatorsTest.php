<?php

use App\Services\AiAssistant\Agent\OpenRouter\OpenRouterContentPartTranslator;
use App\Services\AiAssistant\Agent\OpenRouter\OpenRouterMessageTranslator;
use App\Services\AiAssistant\Agent\OpenRouter\OpenRouterReasoningOptions;
use App\Services\AiAssistant\Agent\OpenRouter\OpenRouterRoutingOptions;
use App\Services\AiAssistant\Agent\OpenRouter\OpenRouterToolTranslator;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Catalog\OpenRouterRouting;
use App\Services\AiAssistant\Model\AttachmentPart;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Model\ToolCallPart;
use App\Services\AiAssistant\Model\ToolDefinition;
use App\Services\AiAssistant\Model\ToolResultPart;

// Seams: each translator of the neutral request to the OpenRouter Chat Completions fields, one file per concern.

/** @param list<NeutralMessage> $messages */
function or_request(array $messages = [], array $tools = [], string $system = 'SYSTEM', array $extra = []): ModelRequest
{
    return new ModelRequest(...[
        'modelId' => 'vendor/model-y', 'system' => $system, 'messages' => $messages, 'tools' => $tools,
        'maxOutputTokens' => 4096, 'timeoutSeconds' => 120, 'connectTimeoutSeconds' => 10,
        ...$extra,
    ]);
}

function or_messages(ModelRequest $request): array
{
    return (new OpenRouterMessageTranslator(new OpenRouterContentPartTranslator))->translate($request);
}

it('puts the system text first and sends a person message as plain text', function () {
    $wire = or_messages(or_request([NeutralMessage::user('hi')]));

    expect($wire)->toBe([['role' => 'system', 'content' => 'SYSTEM'], ['role' => 'user', 'content' => 'hi']]);
});

it('sends an earlier assistant answer as role and content only', function () {
    $wire = or_messages(or_request([new NeutralMessage(NeutralRole::Assistant, [new TextPart('a')])]));

    expect($wire[1])->toBe(['role' => 'assistant', 'content' => 'a']);
});

it('sends the tool calls of an assistant message with null content when it said nothing, and its reasoning blocks unchanged', function () {
    $details = [['type' => 'reasoning.text', 'text' => 'thinking', 'index' => 0]];
    $message = new NeutralMessage(NeutralRole::Assistant, [new ToolCallPart('call_1', 'list_records', '{"a":1}')], ['reasoning_details' => $details, 'reasoning' => 'ignored']);

    expect(or_messages(or_request([$message]))[1])->toBe([
        'role' => 'assistant', 'content' => null,
        'tool_calls' => [['id' => 'call_1', 'type' => 'function', 'function' => ['name' => 'list_records', 'arguments' => '{"a":1}']]],
        'reasoning_details' => $details,
    ]);
});

it('sends the plain reasoning text when there are no reasoning blocks', function () {
    $message = new NeutralMessage(NeutralRole::Assistant, [new TextPart('x'), new ToolCallPart('c', 'n', '{}')], ['reasoning' => 'why']);

    expect(or_messages(or_request([$message]))[1])->toMatchArray(['content' => 'x', 'reasoning' => 'why'])
        ->and(or_messages(or_request([$message]))[1])->not->toHaveKey('reasoning_details');
});

it('sends each tool result as its own tool message, in order, before any text of the same message', function () {
    $message = new NeutralMessage(NeutralRole::User, [new TextPart('go on'), new ToolResultPart('call_a', 'one'), new ToolResultPart('call_b', 'two', isError: true)]);

    expect(array_slice(or_messages(or_request([$message])), 1))->toBe([
        ['role' => 'tool', 'tool_call_id' => 'call_a', 'content' => 'one'],
        ['role' => 'tool', 'tool_call_id' => 'call_b', 'content' => 'two'],
        ['role' => 'user', 'content' => 'go on'],
    ]);
});

it('sends the tools as OpenAI function definitions in the order given, and none when there are none', function () {
    $tools = [new ToolDefinition('list_records', 'Lists', ['type' => 'object']), new ToolDefinition('prepare_write', 'Writes', ['type' => 'object', 'properties' => ['a' => ['type' => 'string']]])];
    $translator = new OpenRouterToolTranslator;

    expect($translator->translate($tools))->toBe([
        ['type' => 'function', 'function' => ['name' => 'list_records', 'description' => 'Lists', 'parameters' => ['type' => 'object']]],
        ['type' => 'function', 'function' => ['name' => 'prepare_write', 'description' => 'Writes', 'parameters' => ['type' => 'object', 'properties' => ['a' => ['type' => 'string']]]]],
    ])->and($translator->translate([]))->toBe([]);
});

it('builds the routing block from the criteria, the max price and the preference (REQUIREMENT CHANGED: no longer sent as given)', function () {
    $routing = ['zdr' => true, 'sort' => 'price', 'max_price' => ['prompt' => '1']];
    $options = new OpenRouterRoutingOptions(new OpenRouterRouting);

    expect($options->provider(or_request(extra: ['routing' => $routing])))->toBe(['zdr' => true, 'sort' => 'throughput', 'max_price' => ['prompt' => '1']])
        ->and($options->provider(or_request(extra: ['routing' => $routing, 'preferredProvider' => 'acme'])))
        ->toBe(['zdr' => true, 'order' => ['acme'], 'allow_fallbacks' => true, 'max_price' => ['prompt' => '1']]);
});

// REQUIREMENT CHANGED (ticket 18): the token limit under max_tokens is gone, the request carries the level or nothing.
it('sends the reasoning level of the request, or no reasoning at all', function () {
    $options = new OpenRouterReasoningOptions;

    expect($options->reasoning(or_request(extra: ['reasoningEffort' => 'high'])))->toBe(['effort' => 'high'])
        ->and($options->reasoning(or_request(extra: ['reasoningMaxTokens' => 2048])))->toBeNull()
        ->and($options->reasoning(or_request()))->toBeNull();
});

it('turns text parts into one string', function () {
    expect((new OpenRouterContentPartTranslator)->content([new TextPart('a'), new TextPart('b')]))->toBe("a\n\nb");
});

// REQUIREMENT CHANGED (ticket 20): an attachment is no longer refused, it becomes a content part.
it('sends image, PDF and audio as image_url, file and input_audio parts, the text first', function () {
    $content = (new OpenRouterContentPartTranslator)->content([
        new TextPart('look'),
        new AttachmentPart(ModelInput::Image, 'image/png', 'p.png', 'AAAA'),
        new AttachmentPart(ModelInput::Document, 'application/pdf', 'd.pdf', 'BBBB'),
        new AttachmentPart(ModelInput::Audio, 'audio/mpeg', 'a.mp3', 'CCCC'),
        new AttachmentPart(ModelInput::Audio, 'audio/x-wav', 'a.wav', 'DDDD'),
    ]);

    expect($content)->toBe([
        ['type' => 'text', 'text' => 'look'],
        ['type' => 'image_url', 'image_url' => ['url' => 'data:image/png;base64,AAAA']],
        ['type' => 'file', 'file' => ['filename' => 'd.pdf', 'file_data' => 'data:application/pdf;base64,BBBB']],
        ['type' => 'input_audio', 'input_audio' => ['data' => 'CCCC', 'format' => 'mp3']],
        ['type' => 'input_audio', 'input_audio' => ['data' => 'DDDD', 'format' => 'wav']],
    ]);
});
