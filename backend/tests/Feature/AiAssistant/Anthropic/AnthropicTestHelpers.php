<?php

use App\Enums\AiService;
use App\Services\AiAssistant\Anthropic\AnthropicConnection;
use App\Services\AiAssistant\Anthropic\AnthropicModelCatalog;
use App\Services\AiAssistant\Anthropic\AnthropicModelClient;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const ANTHROPIC_TEST_KEY = 'sk-ant-FAKE-KEY-0123456789';

function anthropic_key_source(?string $key = ANTHROPIC_TEST_KEY): ApiKeySource
{
    return new class($key) implements ApiKeySource
    {
        public function __construct(private ?string $key) {}

        public function keyFor(AiService $service): ?string
        {
            return $service === AiService::Anthropic ? $this->key : null;
        }
    };
}

function anthropic_catalog(?string $key = ANTHROPIC_TEST_KEY): AnthropicModelCatalog
{
    return new AnthropicModelCatalog(anthropic_key_source($key), new AnthropicConnection('https://anthropic.test'), app(DirectModelPriceService::class));
}

function anthropic_caps(array $override = []): array
{
    $on = ['supported' => true];
    $off = ['supported' => false];

    return array_replace_recursive([
        'image_input' => $on,
        'pdf_input' => $on,
        'effort' => ['supported' => true, 'low' => $on, 'medium' => $on, 'high' => $on, 'max' => $on, 'xhigh' => $on],
        'thinking' => ['supported' => true, 'types' => ['adaptive' => $on, 'enabled' => $off, 'disabled' => $off, 'between_tools' => $off]],
    ], $override);
}

function anthropic_model(string $id, string $name, ?string $line, array $caps, array $extra = []): array
{
    return $extra + [
        'type' => 'model', 'id' => $id, 'display_name' => $name, 'created_at' => '2026-09-21T00:00:00Z',
        'lifecycle' => 'active', 'line' => $line, 'max_input_tokens' => 1000000, 'max_tokens' => 128000, 'capabilities' => $caps,
    ];
}

function anthropic_sse(array $events): string
{
    return implode('', array_map(fn (array $e): string => 'event: '.$e['type']."\ndata: ".json_encode($e)."\n\n", $events));
}

function anthropic_stream(array $blocks, string $stop = 'end_turn', array $usage = []): string
{
    $events = [['type' => 'message_start', 'message' => ['id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'content' => [], 'model' => 'claude-opus-5-5', 'stop_reason' => null, 'usage' => $usage + ['input_tokens' => 25, 'output_tokens' => 1]]], ['type' => 'ping']];
    foreach ($blocks as $i => [$start, $deltas]) {
        $events[] = ['type' => 'content_block_start', 'index' => $i, 'content_block' => $start];
        foreach ($deltas as $delta) {
            $events[] = ['type' => 'content_block_delta', 'index' => $i, 'delta' => $delta];
        }
        $events[] = ['type' => 'content_block_stop', 'index' => $i];
    }
    $events[] = ['type' => 'message_delta', 'delta' => ['stop_reason' => $stop, 'stop_sequence' => null], 'usage' => ['output_tokens' => 15]];
    $events[] = ['type' => 'message_stop'];

    return anthropic_sse($events);
}

function anthropic_text_stream(array $fragments = ['Cia', 'o']): string
{
    return anthropic_stream([[['type' => 'text', 'text' => ''], array_map(fn ($t) => ['type' => 'text_delta', 'text' => $t], $fragments)]]);
}

/**
 * @param  string|list<string>  $body  one stream, or one per call in order
 */
function anthropic_fake(string|array $body, int $status = 200): void
{
    $headers = ['Content-Type' => $status === 200 ? 'text/event-stream' : 'application/json'];
    $answers = Http::sequence();
    foreach ((array) $body as $one) {
        $answers->push($one, $status, $headers);
    }
    Http::fake([
        'anthropic.test/v1/models*' => Http::response(['data' => [
            anthropic_model('claude-opus-5-5', 'Claude Opus 5.5', 'opus', anthropic_caps()),
            anthropic_model('claude-old', 'Claude Opus 4.7', 'opus', anthropic_caps(['effort' => ['xhigh' => ['supported' => false], 'max' => ['supported' => false]]])),
            anthropic_model('claude-haiku-4-5', 'Claude Haiku 4.5', 'haiku', anthropic_caps([
                'effort' => ['supported' => false], 'thinking' => ['types' => ['adaptive' => ['supported' => false]]],
            ])),
        ], 'has_more' => false]),
        'anthropic.test/v1/messages' => $answers,
    ]);
}

function anthropic_client(?string $key = ANTHROPIC_TEST_KEY): AnthropicModelClient
{
    $connection = new AnthropicConnection('https://anthropic.test');
    $catalog = new AnthropicModelCatalog(anthropic_key_source($key), $connection, app(DirectModelPriceService::class));

    return new AnthropicModelClient(anthropic_key_source($key), $connection, $catalog);
}

function anthropic_request(array $messages = [], array $overrides = []): ModelRequest
{
    return new ModelRequest(...($overrides + [
        'modelId' => 'claude-opus-5-5', 'system' => 'SYSTEM PREFIX', 'messages' => $messages ?: [NeutralMessage::user('Ciao')],
        'tools' => [], 'maxOutputTokens' => 4096, 'timeoutSeconds' => 120, 'connectTimeoutSeconds' => 10,
    ]));
}

function anthropic_sent(): array
{
    $sent = Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/v1/messages'));
    expect($sent)->toHaveCount(1);

    return [json_decode($sent->first()[0]->body(), true), $sent->first()[0]];
}
