<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

/**
 * A call the model asks for. `arguments` is the JSON text as the model wrote it.
 */
final readonly class ToolCallPart implements NeutralPart
{
    public function __construct(
        public string $id,
        public string $name,
        public string $arguments,
    ) {}
}
