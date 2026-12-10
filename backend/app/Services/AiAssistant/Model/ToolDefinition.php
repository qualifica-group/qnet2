<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

/**
 * A tool offered to the model. `parameters` is a JSON Schema object; the list of tools keeps a fixed
 * order so the prefix of the request stays the same between calls (cache of the services).
 */
final readonly class ToolDefinition
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public function __construct(
        public string $name,
        public string $description,
        public array $parameters,
    ) {}
}
