<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Model\AttachmentPart;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralPart;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Model\ToolCallPart;
use App\Services\AiAssistant\Model\ToolResultPart;
use InvalidArgumentException;

/**
 * The turn history as the JSON a suspended turn keeps in its saved state, and back, plus the one way a
 * tool result joins the history: results that follow each other share one person message, so every
 * adapter finds the results of a round together.
 */
final class NeutralHistory
{
    /**
     * @param  list<NeutralMessage>  $messages
     * @return list<array<string, mixed>>
     */
    public static function toArray(array $messages): array
    {
        return array_map(static fn (NeutralMessage $message): array => [
            'role' => $message->role->value,
            'parts' => array_map(self::partToArray(...), $message->parts),
            'provider_state' => $message->providerState,
        ], $messages);
    }

    /**
     * @param  list<array<string, mixed>>  $data
     * @return list<NeutralMessage>
     */
    public static function fromArray(array $data): array
    {
        return array_map(static fn (array $message): NeutralMessage => new NeutralMessage(
            NeutralRole::from($message['role']),
            array_map(self::partFromArray(...), $message['parts']),
            $message['provider_state'] ?? [],
        ), $data);
    }

    /**
     * @param  list<NeutralMessage>  $messages
     * @return list<NeutralMessage>
     */
    public static function withResult(array $messages, ToolResultPart $result): array
    {
        $last = $messages === [] ? null : $messages[array_key_last($messages)];

        if ($last !== null && $last->role === NeutralRole::User && $last->parts !== [] && array_all($last->parts, fn (NeutralPart $part): bool => $part instanceof ToolResultPart)) {
            $messages[array_key_last($messages)] = new NeutralMessage(NeutralRole::User, [...$last->parts, $result]);

            return $messages;
        }

        return [...$messages, new NeutralMessage(NeutralRole::User, [$result])];
    }

    /**
     * @return array<string, mixed>
     */
    private static function partToArray(NeutralPart $part): array
    {
        return match (true) {
            $part instanceof TextPart => ['type' => 'text', 'text' => $part->text],
            $part instanceof ToolCallPart => ['type' => 'tool_call', 'id' => $part->id, 'name' => $part->name, 'arguments' => $part->arguments],
            $part instanceof ToolResultPart => ['type' => 'tool_result', 'call_id' => $part->callId, 'content' => $part->content, 'is_error' => $part->isError],
            $part instanceof AttachmentPart => ['type' => 'attachment', 'kind' => $part->kind->value, 'mime' => $part->mime, 'name' => $part->name, 'data' => $part->data],
            default => throw new InvalidArgumentException('Unknown message part.'),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function partFromArray(array $data): NeutralPart
    {
        return match ($data['type']) {
            'text' => new TextPart($data['text']),
            'tool_call' => new ToolCallPart($data['id'], $data['name'], $data['arguments']),
            'tool_result' => new ToolResultPart($data['call_id'], $data['content'], (bool) $data['is_error']),
            'attachment' => new AttachmentPart(ModelInput::from($data['kind']), $data['mime'], $data['name'], $data['data']),
            default => throw new InvalidArgumentException('Unknown message part.'),
        };
    }
}
