<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

/**
 * The result of one call, matched by `callId`. Every call gets exactly one result before the model is
 * called again; an error result has `isError` set.
 */
final readonly class ToolResultPart implements NeutralPart
{
    public function __construct(
        public string $callId,
        public string $content,
        public bool $isError = false,
    ) {}
}
