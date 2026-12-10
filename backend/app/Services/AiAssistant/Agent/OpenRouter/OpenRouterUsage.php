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
            inputTokens: self::count($usage['prompt_tokens'] ?? null),
            outputTokens: self::count($usage['completion_tokens'] ?? null),
            cacheReadTokens: self::count($usage['prompt_tokens_details']['cached_tokens'] ?? null),
            cacheWriteTokens: self::count($usage['prompt_tokens_details']['cache_write_tokens'] ?? null),
            reasoningTokens: self::count($usage['completion_tokens_details']['reasoning_tokens'] ?? null),
            reportedCostUsd: AiMoney::fromNonNegative($usage['cost'] ?? null),
        );
    }

    /** A counter that is not a number of zero or more counts as zero. */
    private static function count(mixed $value): int
    {
        return is_numeric($value) ? max(0, (int) $value) : 0;
    }
}
