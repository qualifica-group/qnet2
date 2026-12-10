<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

/**
 * One call to the model (spec 0456). `system` is the stable prefix (core, instructions, guide index);
 * the same text goes out on every call of a turn. `reasoningEffort` is set only for the main model.
 * `preferredProvider` and `routing` matter only to OpenRouter and are ignored by the other adapters.
 * The timeouts come from the operating parameters in force; `reasoningMaxTokens` (OpenRouter) limits the
 * reasoning under `maxOutputTokens`; `sessionId` groups the calls of one conversation where a service wants it.
 */
final readonly class ModelRequest
{
    /**
     * @param  list<NeutralMessage>  $messages
     * @param  list<ToolDefinition>  $tools
     * @param  array<string, mixed>  $routing  the `provider` block of OpenRouter, without the preference
     */
    public function __construct(
        public string $modelId,
        public string $system,
        public array $messages,
        public array $tools,
        public int $maxOutputTokens,
        public int $timeoutSeconds,
        public int $connectTimeoutSeconds,
        public ?string $reasoningEffort = null,
        public ?string $preferredProvider = null,
        public array $routing = [],
        public ?int $reasoningMaxTokens = null,
        public ?string $sessionId = null,
    ) {}
}
