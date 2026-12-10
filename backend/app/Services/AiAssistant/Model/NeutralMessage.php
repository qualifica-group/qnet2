<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

use InvalidArgumentException;

/**
 * One message of the turn history in the format that belongs to no service (spec 0456, ADR 0029).
 * Assistant messages hold text and tool calls; user messages hold text, attachments and tool results.
 * `providerState` is what a service wants sent back unchanged (OpenRouter reasoning blocks); an adapter
 * ignores state that is not its own.
 */
final readonly class NeutralMessage
{
    /**
     * @param  list<NeutralPart>  $parts
     * @param  array<string, mixed>  $providerState
     */
    public function __construct(
        public NeutralRole $role,
        public array $parts,
        public array $providerState = [],
    ) {
        foreach ($parts as $part) {
            $assistantOnly = $part instanceof ToolCallPart;
            $userOnly = $part instanceof AttachmentPart || $part instanceof ToolResultPart;
            if (($assistantOnly && $role !== NeutralRole::Assistant) || ($userOnly && $role !== NeutralRole::User)) {
                throw new InvalidArgumentException('A message part is on the wrong side of the conversation.');
            }
        }
    }

    public static function user(string $text): self
    {
        return new self(NeutralRole::User, [new TextPart($text)]);
    }
}
