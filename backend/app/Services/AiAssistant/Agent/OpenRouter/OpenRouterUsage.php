<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent\OpenRouter;

use App\Services\AiAssistant\Costs\AiMoney;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;

/**
 * The `usage` object of a chat completion in the fields every service shares. The cost is the one
 * OpenRouter charged (`usage.cost`); one that is not a number of zero or more counts as missing.
 */
final class OpenRouterUsage
{
    /**
     * @param  array<string, mixed>  $usage
     */
    public static function normalize(array $usage): NormalizedTokenUsage
    {
        return new NormalizedTokenUsage(
            inputTokens: (int) ($usage['prompt_tokens'] ?? 0),
            outputTokens: (int) ($usage['completion_tokens'] ?? 0),
            cacheReadTokens: (int) ($usage['prompt_tokens_details']['cached_tokens'] ?? 0),
            reasoningTokens: (int) ($usage['completion_tokens_details']['reasoning_tokens'] ?? 0),
            reportedCostUsd: AiMoney::fromNonNegative($usage['cost'] ?? null),
        );
    }
}
