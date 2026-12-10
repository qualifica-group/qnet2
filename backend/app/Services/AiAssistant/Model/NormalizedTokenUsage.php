<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

/**
 * What one model call used, in the same fields for every service (spec 0456). `inputTokens` is the whole
 * input, of which `cacheReadTokens` were read from the cache; `outputTokens` is the whole output, of which
 * `reasoningTokens` were reasoning. `cacheWriteTokens` is what the call wrote to the cache (0 where the
 * service does not report it). `reportedCostUsd` is the cost the service charged (OpenRouter `usage.cost`);
 * null for Anthropic and OpenAI, whose cost is the tokens times the configured prices.
 */
final readonly class NormalizedTokenUsage
{
    public function __construct(
        public int $inputTokens = 0,
        public int $outputTokens = 0,
        public int $cacheReadTokens = 0,
        public int $cacheWriteTokens = 0,
        public int $reasoningTokens = 0,
        public ?string $reportedCostUsd = null,
    ) {}
}
