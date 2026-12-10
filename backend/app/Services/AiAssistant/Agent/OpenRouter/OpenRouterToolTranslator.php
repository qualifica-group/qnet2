<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent\OpenRouter;

use App\Services\AiAssistant\Model\ToolDefinition;

/**
 * The tools offered to the model as OpenAI function definitions, in the order given (the order is part
 * of the cacheable prefix of the request).
 */
final class OpenRouterToolTranslator
{
    /**
     * @param  list<ToolDefinition>  $tools
     * @return list<array<string, mixed>>
     */
    public function translate(array $tools): array
    {
        return array_map(static fn (ToolDefinition $tool): array => [
            'type' => 'function',
            'function' => ['name' => $tool->name, 'description' => $tool->description, 'parameters' => $tool->parameters],
        ], $tools);
    }
}
