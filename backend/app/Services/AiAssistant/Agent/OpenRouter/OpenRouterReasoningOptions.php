<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent\OpenRouter;

use App\Services\AiAssistant\Model\ModelRequest;

/**
 * The `reasoning` block of the request: the level of the model when the request carries one, else none (a key
 * the model does not declare would exclude providers under `require_parameters`). The level reaches the request
 * only for the main model; a reserve is sent without it and keeps its own default.
 */
final class OpenRouterReasoningOptions
{
    /**
     * @return array{effort: string}|null
     */
    public function reasoning(ModelRequest $request): ?array
    {
        return $request->reasoningEffort === null ? null : ['effort' => $request->reasoningEffort];
    }
}
