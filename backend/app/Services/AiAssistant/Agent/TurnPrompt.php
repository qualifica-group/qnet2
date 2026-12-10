<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\ToolDefinition;

/**
 * What the turn sends to the model, in the format of no service: the stable system text, the history
 * so far and the tools. The turn grows it by one message at a time; the adapters translate it.
 */
final readonly class TurnPrompt
{
    /**
     * @param  list<NeutralMessage>  $messages
     * @param  list<ToolDefinition>  $tools
     */
    public function __construct(
        public string $system,
        public array $messages,
        public array $tools = [],
    ) {}

    /**
     * @param  list<NeutralMessage>  $messages
     */
    public function withMessages(array $messages): self
    {
        return new self($this->system, $messages, $this->tools);
    }
}
