<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent\OpenRouter;

use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Model\ToolCallPart;
use App\Services\AiAssistant\Model\ToolResultPart;

/**
 * The neutral history as the `messages` of a Chat Completions request: the system text first, then each
 * message in order. The tool results of a person message become one `tool` message each, before its text.
 * The reasoning of an assistant message goes back as OpenRouter wrote it: its blocks, else its plain text.
 */
final class OpenRouterMessageTranslator
{
    public function __construct(private readonly OpenRouterContentPartTranslator $content) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function translate(ModelRequest $request): array
    {
        $wire = [['role' => 'system', 'content' => $request->system]];

        foreach ($request->messages as $message) {
            array_push($wire, ...($message->role === NeutralRole::Assistant ? [$this->assistant($message)] : $this->user($message)));
        }

        return $wire;
    }

    /**
     * @return array<string, mixed>
     */
    private function assistant(NeutralMessage $message): array
    {
        $text = implode("\n\n", array_map(
            fn (TextPart $part): string => $part->text,
            array_filter($message->parts, fn (mixed $part): bool => $part instanceof TextPart),
        ));
        $calls = array_values(array_filter($message->parts, fn (mixed $part): bool => $part instanceof ToolCallPart));

        $wire = ['role' => 'assistant', 'content' => $text === '' ? null : $text];

        if ($calls !== []) {
            $wire['tool_calls'] = array_map(static fn (ToolCallPart $call): array => [
                'id' => $call->id,
                'type' => 'function',
                'function' => ['name' => $call->name, 'arguments' => $call->arguments],
            ], $calls);
        }

        if (($message->providerState['reasoning_details'] ?? []) !== []) {
            $wire['reasoning_details'] = $message->providerState['reasoning_details'];
        } elseif (isset($message->providerState['reasoning'])) {
            $wire['reasoning'] = $message->providerState['reasoning'];
        }

        return $wire;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function user(NeutralMessage $message): array
    {
        $wire = [];
        foreach ($message->parts as $part) {
            if ($part instanceof ToolResultPart) {
                $wire[] = ['role' => 'tool', 'tool_call_id' => $part->callId, 'content' => $part->content];
            }
        }

        $others = array_values(array_filter($message->parts, fn (mixed $part): bool => ! $part instanceof ToolResultPart));
        if ($others !== []) {
            $wire[] = ['role' => 'user', 'content' => $this->content->content($others)];
        }

        return $wire;
    }
}
