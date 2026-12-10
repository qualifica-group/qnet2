<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\OpenAi;

use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Model\AttachmentPart;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Model\ToolCallPart;
use App\Services\AiAssistant\Model\ToolResultPart;
use stdClass;

/**
 * The neutral history as the `input` items of the Responses API (stateless: nothing is stored at OpenAI).
 * Tool results are standalone `function_call_output` items placed before the rest of the user message.
 * An assistant message that kept the items of its own call (`providerState`) is replayed as they came,
 * because reasoning models want their reasoning items back with the tool results.
 */
final class OpenAiInputBuilder
{
    public const string STATE_KEY = 'openai_output';

    /**
     * @param  list<NeutralMessage>  $messages
     * @return list<array<string, mixed>>
     *
     * @throws ModelCallException an attachment the Responses API cannot read
     */
    public static function build(array $messages): array
    {
        $items = [];
        foreach ($messages as $message) {
            array_push($items, ...($message->role === NeutralRole::User ? self::user($message) : self::assistant($message)));
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function user(NeutralMessage $message): array
    {
        $items = [];
        $content = [];
        foreach ($message->parts as $part) {
            if ($part instanceof ToolResultPart) {
                $items[] = ['type' => 'function_call_output', 'call_id' => $part->callId, 'output' => $part->content];
            } elseif ($part instanceof TextPart) {
                $content[] = ['type' => 'input_text', 'text' => $part->text];
            } elseif ($part instanceof AttachmentPart) {
                $content[] = self::attachment($part);
            }
        }

        return $content === [] ? $items : [...$items, ['role' => 'user', 'content' => $content]];
    }

    /**
     * @return array<string, mixed>
     */
    private static function attachment(AttachmentPart $part): array
    {
        $dataUrl = 'data:'.$part->mime.';base64,'.$part->data;

        return match ($part->kind) {
            ModelInput::Image => ['type' => 'input_image', 'image_url' => $dataUrl],
            ModelInput::Document => ['type' => 'input_file', 'filename' => $part->name, 'file_data' => $dataUrl],
            default => throw new ModelCallException(ModelFailureKind::BadRequest, 'attachment_not_supported'),
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function assistant(NeutralMessage $message): array
    {
        $kept = $message->providerState[self::STATE_KEY] ?? null;
        if (is_array($kept) && $kept !== []) {
            return self::replay($kept);
        }

        $items = [];
        foreach ($message->parts as $part) {
            if ($part instanceof TextPart && $part->text !== '') {
                $items[] = ['role' => 'assistant', 'content' => $part->text];
            } elseif ($part instanceof ToolCallPart) {
                $items[] = self::functionCall($part->id, $part->name, $part->arguments);
            }
        }

        return $items;
    }

    /**
     * Without encrypted content a reasoning item cannot be sent back; the ids of the other items then point
     * to nothing and go too.
     *
     * @param  list<array<string, mixed>>  $kept
     * @return list<array<string, mixed>>
     */
    private static function replay(array $kept): array
    {
        $items = array_values(array_filter($kept, fn (array $item): bool => ($item['type'] ?? null) !== 'reasoning' || filled($item['encrypted_content'] ?? null)));
        $droppedReasoning = count($items) !== count($kept);

        return array_map(function (array $item) use ($droppedReasoning): array {
            if (($item['type'] ?? null) === 'function_call') {
                $item['arguments'] = self::objectJson((string) ($item['arguments'] ?? ''));
            }
            if ($droppedReasoning && ($item['type'] ?? null) !== 'reasoning') {
                unset($item['id']);
            }

            return $item;
        }, $items);
    }

    /**
     * @return array<string, mixed>
     */
    private static function functionCall(string $callId, string $name, string $arguments): array
    {
        return ['type' => 'function_call', 'call_id' => $callId, 'name' => $name, 'arguments' => self::objectJson($arguments)];
    }

    /**
     * The API rejects a request that carries a call whose arguments are not a JSON object. The model's text
     * is kept when it is one; anything else goes out as `{}` and the call already got an error result.
     */
    private static function objectJson(string $arguments): string
    {
        return json_decode($arguments) instanceof stdClass ? $arguments : '{}';
    }
}
