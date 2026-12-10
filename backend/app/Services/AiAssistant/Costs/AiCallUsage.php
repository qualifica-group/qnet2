<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Services\AiAssistant\Agent\OpenRouter\OpenRouterUsage;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;

/**
 * What one model call reported: tokens and the cost the service charged (OpenRouter `usage.cost`).
 * `costUsd` is null when the response carried no cost or one that is not a number of zero or more.
 */
final readonly class AiCallUsage
{
    public function __construct(
        public string $modelId,
        public ?string $provider,
        public int $inputTokens,
        public int $outputTokens,
        public int $cachedTokens,
        public int $reasoningTokens,
        public ?string $costUsd,
    ) {}

    /**
     * What a call used, from the usage every adapter returns; the cost is the one the service reported.
     */
    public static function fromNormalized(string $modelId, ?string $provider, NormalizedTokenUsage $usage): self
    {
        return new self(
            modelId: $modelId,
            provider: $provider,
            inputTokens: $usage->inputTokens,
            outputTokens: $usage->outputTokens,
            cachedTokens: $usage->cacheReadTokens,
            reasoningTokens: $usage->reasoningTokens,
            costUsd: $usage->reportedCostUsd,
        );
    }

    /**
     * @param  array<string, mixed>  $usage  the `usage` object of a chat completion
     */
    public static function fromOpenRouter(string $modelId, ?string $provider, array $usage): self
    {
        return self::fromNormalized($modelId, $provider, OpenRouterUsage::normalize($usage));
    }
}
