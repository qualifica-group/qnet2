<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

/**
 * OpenRouter usage figures for the model list (ticket 17). Both maps are keyed by model id.
 * `unavailableReason` is a fixed code (`no_key`, `unavailable`) when the tool-calling usage is empty.
 */
final readonly class OpenRouterUsageSnapshot
{
    /**
     * @param  array<string, int>  $trendRank  1 = most used this week
     * @param  array<string, int>  $toolUsage7d  tokens in 7 days, a minimum: days outside the daily top of OpenRouter are not counted
     */
    public function __construct(
        public array $trendRank,
        public array $toolUsage7d,
        public ?string $asOf,
        public ?string $unavailableReason,
    ) {}

    /**
     * @param  array{trend_rank: array<string, int>, tool_usage_7d: array<string, int>, as_of: ?string, unavailable_reason: ?string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['trend_rank'], $data['tool_usage_7d'], $data['as_of'], $data['unavailable_reason']);
    }

    /**
     * @return array{trend_rank: array<string, int>, tool_usage_7d: array<string, int>, as_of: ?string, unavailable_reason: ?string}
     */
    public function toArray(): array
    {
        return [
            'trend_rank' => $this->trendRank,
            'tool_usage_7d' => $this->toolUsage7d,
            'as_of' => $this->asOf,
            'unavailable_reason' => $this->unavailableReason,
        ];
    }
}
