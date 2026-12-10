<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\OpenAi;

use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;
use App\Services\AiAssistant\Model\ToolCallPart;

/**
 * Assembles the events of a streamed Responses API call: text deltas, finished output items (function
 * calls, reasoning) and the final `response.*` event with status and usage.
 */
final class OpenAiResponseStream
{
    private const array KEY_ERRORS = ['invalid_api_key', 'invalid_organization', 'insufficient_permissions'];

    /**
     * Codes of a response the service refuses for what it was sent (the prompt or an attachment): no other model will accept it.
     * The image codes are those of `ResponseError.code`; a refusal by content policy stays an outage, another service may take it.
     */
    private const array BAD_REQUEST_ERRORS = [
        'invalid_prompt', 'invalid_request_error', 'invalid_image', 'invalid_image_format', 'invalid_base64_image', 'invalid_image_url',
        'image_too_large', 'image_too_small', 'image_parse_error', 'invalid_image_mode', 'image_file_too_large',
        'unsupported_image_media_type', 'empty_image_file', 'failed_to_download_image', 'image_file_not_found',
    ];

    /** A call that arrives without `arguments` is malformed: `null` is not an object, so the turn refuses it instead of running `{}`. */
    private const string NO_ARGUMENTS = 'null';

    private const array INCOMPLETE_FINISH = ['max_output_tokens' => 'length', 'content_filter' => 'content_filter'];

    private string $text = '';

    /** @var list<ToolCallPart> */
    private array $toolCalls = [];

    /** @var list<array<string, mixed>> */
    private array $items = [];

    private ?array $final = null;

    private ?string $finish = null;

    /** @var array<string, mixed> the last `usage` the service declared, also on a failed response */
    private array $rawUsage = [];

    /** True once an event arrived: the service may have charged the call. */
    public bool $started = false;

    /**
     * @param  array<string, mixed>  $event
     * @param  (callable(string): void)|null  $onText
     *
     * @throws ModelCallException
     */
    public function absorb(array $event, ?callable $onText): void
    {
        $this->started = true;
        if (is_array($event['response']['usage'] ?? null)) {
            $this->rawUsage = $event['response']['usage'];
        }

        match ($event['type'] ?? null) {
            'response.output_text.delta', 'response.refusal.delta' => $this->text($event, $onText),
            'response.output_item.done' => $this->item($event['item'] ?? null),
            'response.completed', 'response.incomplete' => $this->finish($event),
            'response.failed' => throw self::failure($event['response']['error'] ?? []),
            'error' => throw self::failure($event),
            default => null,
        };
    }

    /**
     * @throws ModelCallException the stream ended before the final event
     */
    public function result(): ModelResponse
    {
        if ($this->final === null) {
            throw new ModelCallException(ModelFailureKind::Outage, 'truncated_stream');
        }

        return new ModelResponse(
            text: $this->text,
            toolCalls: $this->toolCalls,
            finishReason: $this->finish ?? ($this->toolCalls === [] ? 'stop' : 'tool_calls'),
            usage: $this->usage(),
            model: is_string($this->final['model'] ?? null) ? $this->final['model'] : null,
            provider: 'openai',
            providerState: $this->items === [] ? [] : [OpenAiInputBuilder::STATE_KEY => $this->items],
        );
    }

    public function usage(): NormalizedTokenUsage
    {
        $usage = $this->rawUsage;

        return new NormalizedTokenUsage(
            inputTokens: (int) ($usage['input_tokens'] ?? 0),
            outputTokens: (int) ($usage['output_tokens'] ?? 0),
            cacheReadTokens: (int) ($usage['input_tokens_details']['cached_tokens'] ?? 0),
            cacheWriteTokens: (int) ($usage['input_tokens_details']['cache_write_tokens'] ?? 0),
            reasoningTokens: (int) ($usage['output_tokens_details']['reasoning_tokens'] ?? 0),
        );
    }

    /**
     * Failure kinds follow the chain of fallbacks: a refused key ends the turn, a bad request does not move,
     * everything else (limits, server errors, context too long) is an outage.
     *
     * @param  array<string, mixed>  $error  `code` and `message`; the message is never kept
     */
    public static function failure(array $error): ModelCallException
    {
        $code = is_string($error['code'] ?? null) ? $error['code'] : 'unknown';
        $kind = match (true) {
            in_array($code, self::KEY_ERRORS, true) => ModelFailureKind::KeyRejected,
            in_array($code, self::BAD_REQUEST_ERRORS, true) => ModelFailureKind::BadRequest,
            default => ModelFailureKind::Outage,
        };

        return new ModelCallException($kind, 'openai_'.preg_replace('/[^a-z0-9_]/', '', strtolower($code)));
    }

    /**
     * @param  array<string, mixed>  $event
     * @param  (callable(string): void)|null  $onText
     */
    private function text(array $event, ?callable $onText): void
    {
        $delta = $event['delta'] ?? null;
        if (is_string($delta) && $delta !== '') {
            $this->text .= $delta;
            if ($onText !== null) {
                $onText($delta);
            }
        }
    }

    private function item(mixed $item): void
    {
        if (! is_array($item)) {
            return;
        }

        $this->items[] = $item;

        if (($item['type'] ?? null) === 'function_call') {
            $this->toolCalls[] = new ToolCallPart((string) ($item['call_id'] ?? ''), (string) ($item['name'] ?? ''), (string) ($item['arguments'] ?? self::NO_ARGUMENTS));
        }
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function finish(array $event): void
    {
        $this->final = is_array($event['response'] ?? null) ? $event['response'] : [];
        $reason = $this->final['incomplete_details']['reason'] ?? null;
        $this->finish = is_string($reason) ? (self::INCOMPLETE_FINISH[$reason] ?? 'stop') : null;
    }
}
