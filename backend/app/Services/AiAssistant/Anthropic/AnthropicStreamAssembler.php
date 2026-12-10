<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Anthropic;

use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;
use App\Services\AiAssistant\Model\ToolCallPart;
use JsonException;
use Throwable;

/**
 * Builds the answer from the events of the Messages API stream, in the order they arrive: the blocks by
 * `index`, the `usage` of `message_delta` (its output count is cumulative), the stop reason. An `error`
 * event or a stream that ends before `message_stop` is a failure. Usage is normalised: `inputTokens` is the
 * whole input (uncached + cache read + cache written).
 */
final class AnthropicStreamAssembler
{
    private const FINISH = ['end_turn' => 'stop', 'stop_sequence' => 'stop', 'tool_use' => 'tool_calls', 'max_tokens' => 'length'];

    /** @var array<int, array<string, mixed>> */
    private array $blocks = [];

    /** @var array<string, int> */
    private array $usage = ['input_tokens' => 0, 'output_tokens' => 0, 'cache_read_input_tokens' => 0, 'cache_creation_input_tokens' => 0];

    private ?string $model = null;

    private ?string $stopReason = null;

    private bool $finished = false;

    private bool $started = false;

    /**
     * @param  iterable<array{event: ?string, data: string}>  $events
     * @param  (callable(string): void)|null  $onText
     *
     * @throws ModelCallException
     */
    public function assemble(iterable $events, ?callable $onText): ModelResponse
    {
        try {
            foreach ($events as $event) {
                $this->started = true;
                $this->absorb($this->decode($event['data']), $onText);
            }

            if (! $this->finished) {
                throw new ModelCallException(ModelFailureKind::Outage);
            }
        } catch (ModelCallException $exception) {
            // The response began: the service may have charged it, with the usage declared up to here.
            throw new ModelCallException($exception->kind, '', $this->started, $this->normalisedUsage(), true);
        } catch (Throwable) {
            // Read timeouts and cut connections in the middle of the stream.
            throw new ModelCallException(ModelFailureKind::Outage, '', $this->started, $this->normalisedUsage(), $this->started);
        }

        return $this->response();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function absorb(array $event, ?callable $onText): void
    {
        match ($event['type'] ?? null) {
            'message_start' => $this->start((array) ($event['message'] ?? [])),
            'content_block_start' => $this->blocks[(int) $event['index']] = (array) ($event['content_block'] ?? []) + ['type' => 'unknown'],
            'content_block_delta' => $this->delta((int) $event['index'], (array) ($event['delta'] ?? []), $onText),
            'message_delta' => $this->end($event),
            'message_stop' => $this->finished = true,
            'error' => throw new ModelCallException(AnthropicFailure::kind(0, (string) ($event['error']['type'] ?? ''), (string) ($event['error']['message'] ?? ''))),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function start(array $message): void
    {
        $this->model = is_string($message['model'] ?? null) ? $message['model'] : null;
        $this->mergeUsage((array) ($message['usage'] ?? []));
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function end(array $event): void
    {
        $this->stopReason = $event['delta']['stop_reason'] ?? $this->stopReason;
        $this->mergeUsage((array) ($event['usage'] ?? []));
    }

    /**
     * @param  array<string, mixed>  $usage
     */
    private function mergeUsage(array $usage): void
    {
        foreach (array_keys($this->usage) as $field) {
            if (isset($usage[$field])) {
                $this->usage[$field] = (int) $usage[$field];
            }
        }
    }

    /**
     * @param  array<string, mixed>  $delta
     */
    private function delta(int $index, array $delta, ?callable $onText): void
    {
        $block = &$this->blocks[$index];
        switch ($delta['type'] ?? null) {
            case 'text_delta':
                $block['text'] = ($block['text'] ?? '').$delta['text'];
                if ($onText !== null && $delta['text'] !== '') {
                    $onText($delta['text']);
                }
                break;
            case 'input_json_delta':
                $block['json'] = ($block['json'] ?? '').$delta['partial_json'];
                break;
            case 'thinking_delta':
                $block['thinking'] = ($block['thinking'] ?? '').$delta['thinking'];
                break;
            case 'signature_delta':
                $block['signature'] = ($block['signature'] ?? '').$delta['signature'];
                break;
        }
    }

    private function response(): ModelResponse
    {
        $text = '';
        $calls = [];
        $content = [];
        $thinks = false;
        ksort($this->blocks);

        // The message goes back as it came, block by block, when it carries reasoning; a call keeps only its id there:
        // its arguments come from the call itself, since a saved `{}` reads back as `[]`.
        foreach ($this->blocks as $block) {
            switch ($block['type']) {
                case 'text':
                    if (($block['text'] ?? '') !== '') {
                        $text .= $block['text'];
                        $content[] = ['type' => 'text', 'text' => (string) $block['text']];
                    }
                    break;
                case 'tool_use':
                    $calls[] = new ToolCallPart((string) $block['id'], (string) $block['name'], $this->arguments($block));
                    $content[] = ['type' => 'tool_use', 'id' => (string) $block['id']];
                    break;
                case 'thinking':
                    $thinks = true;
                    $content[] = ['type' => 'thinking', 'thinking' => (string) ($block['thinking'] ?? ''), 'signature' => (string) ($block['signature'] ?? '')];
                    break;
                case 'redacted_thinking':
                    $thinks = true;
                    $content[] = ['type' => 'redacted_thinking', 'data' => (string) $block['data']];
                    break;
            }
        }

        $stop = (string) $this->stopReason;

        return new ModelResponse(
            text: $text,
            toolCalls: $calls,
            finishReason: self::FINISH[$stop] ?? $stop,
            usage: $this->normalisedUsage(),
            model: $this->model,
            providerState: $thinks ? [AnthropicRequestBuilder::STATE_KEY => ['content' => $content]] : [],
        );
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function arguments(array $block): string
    {
        // A call cut by the output limit is incomplete: `null` is not an object, so the turn refuses it instead of running `{}`.
        if ($this->stopReason === 'max_tokens') {
            return 'null';
        }

        $json = (string) ($block['json'] ?? '');
        if ($json !== '') {
            return $json;
        }

        return empty($block['input']) ? '{}' : (string) json_encode($block['input']);
    }

    private function normalisedUsage(): NormalizedTokenUsage
    {
        return new NormalizedTokenUsage(
            inputTokens: $this->usage['input_tokens'] + $this->usage['cache_read_input_tokens'] + $this->usage['cache_creation_input_tokens'],
            outputTokens: $this->usage['output_tokens'],
            cacheReadTokens: $this->usage['cache_read_input_tokens'],
            cacheWriteTokens: $this->usage['cache_creation_input_tokens'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $data): array
    {
        try {
            $decoded = json_decode($data, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ModelCallException(ModelFailureKind::Outage);
        }

        return is_array($decoded) ? $decoded : [];
    }
}
