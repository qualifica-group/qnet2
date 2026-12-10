<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent\OpenRouter;

use App\Services\AiAssistant\Model\ModelRequest;

/**
 * The `reasoning` block of the request: the level when the settings set one, else the token limit that
 * keeps the reasoning under `max_tokens`, else none (a key the model does not declare would exclude
 * providers under `require_parameters`). OpenRouter takes one of the two, never both.
 */
final class OpenRouterReasoningOptions
{
    /**
     * @return array<string, int|string>|null
     */
    public function reasoning(ModelRequest $request): ?array
    {
        return match (true) {
            $request->reasoningEffort !== null => ['effort' => $request->reasoningEffort],
            $request->reasoningMaxTokens !== null => ['max_tokens' => $request->reasoningMaxTokens],
            default => null,
        };
    }
}
