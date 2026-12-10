<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Anthropic;

use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Model\AttachmentPart;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Model\ToolCallPart;
use App\Services\AiAssistant\Model\ToolDefinition;
use App\Services\AiAssistant\Model\ToolResultPart;
use stdClass;

/**
 * The neutral request as the body of `POST /v1/messages` (streaming). Tool results go first in the user
 * message that answers the calls, one for each call (a missing one is an error result with a fixed code,
 * a result of no call is dropped), then files, then text. `system` is one block with the cache breakpoint:
 * the prefix is tools, then system, so the breakpoint covers both and the text must not change in a turn.
 */
final class AnthropicRequestBuilder
{
    public const STATE_KEY = 'anthropic';

    public const MISSING_RESULT = 'tool_result_missing';

    /**
     * @param  list<string>  $levels  effort levels the model declares
     * @param  bool  $adaptiveThinking  the model takes `thinking: {type: adaptive}`
     * @return array<string, mixed>
     */
    public function build(ModelRequest $request, array $levels, bool $adaptiveThinking): array
    {
        $body = [
            'model' => $request->modelId,
            'stream' => true,
            'max_tokens' => $request->maxOutputTokens,
            'messages' => $this->messages($request->messages),
        ];

        if ($request->system !== '') {
            $body['system'] = [['type' => 'text', 'text' => $request->system, 'cache_control' => ['type' => 'ephemeral']]];
        }

        if ($request->tools !== []) {
            $body['tools'] = array_map($this->tool(...), $request->tools);
            // One call per round: the connector runs one execution per user at a time.
            $body['tool_choice'] = ['type' => 'auto', 'disable_parallel_tool_use' => true];
        }

        if ($request->reasoningEffort !== null) {
            if (in_array($request->reasoningEffort, $levels, true)) {
                $body['output_config'] = ['effort' => $request->reasoningEffort];
            }
            if ($adaptiveThinking) {
                $body['thinking'] = ['type' => 'adaptive'];
            }
        }

        return $body;
    }

    /**
     * @param  list<NeutralMessage>  $neutral
     * @return list<array<string, mixed>>
     */
    private function messages(array $neutral): array
    {
        $out = [];
        $pending = [];

        foreach ($neutral as $message) {
            if ($message->role === NeutralRole::User) {
                $content = $this->userContent($message, $pending);
                $pending = [];
                $role = 'user';
            } else {
                if ($pending !== []) {
                    $out[] = ['role' => 'user', 'content' => $this->missingResults($pending)];
                }
                $content = $this->assistantContent($message);
                $pending = array_values(array_map(fn (ToolCallPart $call): string => $call->id, array_filter($message->parts, fn ($part): bool => $part instanceof ToolCallPart)));
                $role = 'assistant';
            }

            if ($content !== []) {
                $out[] = ['role' => $role, 'content' => $content];
            }
        }

        if ($pending !== []) {
            $out[] = ['role' => 'user', 'content' => $this->missingResults($pending)];
        }

        return $out;
    }

    /**
     * @param  list<string>  $pending  ids of the calls of the previous assistant message
     * @return list<array<string, mixed>>
     */
    private function userContent(NeutralMessage $message, array $pending): array
    {
        $results = [];
        $files = [];
        $texts = [];
        foreach ($message->parts as $part) {
            match (true) {
                $part instanceof ToolResultPart => $results[$part->callId] = $part,
                $part instanceof AttachmentPart => $files[] = $this->file($part),
                $part instanceof TextPart && $part->text !== '' => $texts[] = ['type' => 'text', 'text' => $part->text],
                default => null,
            };
        }

        $blocks = array_map(fn (string $id): array => isset($results[$id]) ? $this->result($results[$id]) : $this->missingResult($id), $pending);

        return [...$blocks, ...$files, ...$texts];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function assistantContent(NeutralMessage $message): array
    {
        $blocks = [];
        $calls = [];
        foreach ($message->parts as $part) {
            if ($part instanceof TextPart && $part->text !== '') {
                $blocks[] = ['type' => 'text', 'text' => $part->text];
            } elseif ($part instanceof ToolCallPart) {
                $input = json_decode($part->arguments);
                $blocks[] = $calls[$part->id] = ['type' => 'tool_use', 'id' => $part->id, 'name' => $part->name, 'input' => is_object($input) ? $input : new stdClass];
            }
        }

        $kept = $message->providerState[self::STATE_KEY]['content'] ?? null;
        if (! is_array($kept) || $kept === []) {
            return $blocks;
        }

        // With reasoning the service wants the message back exactly as it sent it: same blocks, same order.
        $replay = [];
        foreach ($kept as $block) {
            if (($block['type'] ?? null) !== 'tool_use') {
                $replay[] = $block;
            } elseif (isset($calls[$block['id'] ?? ''])) {
                $replay[] = $calls[$block['id']];
            }
        }

        return $replay;
    }

    /**
     * @return array<string, mixed>
     */
    private function file(AttachmentPart $part): array
    {
        return [
            'type' => $part->kind === ModelInput::Image ? 'image' : 'document',
            'source' => ['type' => 'base64', 'media_type' => $part->mime, 'data' => $part->data],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function result(ToolResultPart $part): array
    {
        return ['type' => 'tool_result', 'tool_use_id' => $part->callId]
            + ($part->content === '' ? [] : ['content' => $part->content])
            + ($part->isError ? ['is_error' => true] : []);
    }

    /**
     * @return array<string, mixed>
     */
    private function missingResult(string $id): array
    {
        return ['type' => 'tool_result', 'tool_use_id' => $id, 'content' => self::MISSING_RESULT, 'is_error' => true];
    }

    /**
     * @param  list<string>  $ids
     * @return list<array<string, mixed>>
     */
    private function missingResults(array $ids): array
    {
        return array_map($this->missingResult(...), $ids);
    }

    /**
     * @return array<string, mixed>
     */
    private function tool(ToolDefinition $tool): array
    {
        return ['name' => $tool->name, 'description' => $tool->description, 'input_schema' => $this->schema($tool->parameters)];
    }

    /**
     * A JSON Schema object whose `properties` is empty must stay an object: PHP would write `[]`.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private function schema(array $schema): array
    {
        foreach ($schema as $key => $value) {
            if ($key === 'properties' && $value === []) {
                $schema[$key] = new stdClass;
            } elseif (is_array($value)) {
                $schema[$key] = $this->schema($value);
            }
        }

        return $schema;
    }
}
