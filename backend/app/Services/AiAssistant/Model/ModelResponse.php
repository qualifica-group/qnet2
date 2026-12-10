<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

/**
 * The answer of one call, complete (the stream is already assembled). `model` and `provider` are what
 * answered, which may differ from the request; the costs ledger records them.
 */
final readonly class ModelResponse
{
    /**
     * @param  list<ToolCallPart>  $toolCalls
     * @param  array<string, mixed>  $providerState  to be kept on the assistant message and sent back unchanged
     */
    public function __construct(
        public string $text,
        public array $toolCalls,
        public string $finishReason,
        public NormalizedTokenUsage $usage,
        public ?string $model = null,
        public ?string $provider = null,
        public array $providerState = [],
    ) {}
}
