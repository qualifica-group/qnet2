<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

/**
 * One model of a service in the same shape for all three services (spec 0456). Context and dates are
 * raw (tokens, ISO-8601): the "128K" and date formats belong to the frontend. `name` has the family
 * removed. `toolUsage7d` and `trendRank` exist only for OpenRouter and are null elsewhere or when the
 * ranking is unavailable.
 */
final readonly class ModelDescriptor
{
    /**
     * @param  list<ModelInput>  $inputs
     * @param  list<string>  $reasoningLevels  empty: the model takes no level
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $family,
        public ?string $releasedAt,
        public int $contextLength,
        public ?int $maxOutputTokens,
        public array $inputs,
        public array $reasoningLevels,
        public ?string $reasoningDefault,
        public bool $reasoningRequired,
        public bool $supportsTools,
        public ModelPrices $prices,
        public ?int $toolUsage7d = null,
        public ?int $trendRank = null,
    ) {}

    public function accepts(ModelInput $input): bool
    {
        return in_array($input, $this->inputs, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'family' => $this->family,
            'released_at' => $this->releasedAt,
            'context_length' => $this->contextLength,
            'max_output_tokens' => $this->maxOutputTokens,
            'inputs' => array_map(fn (ModelInput $input): string => $input->value, $this->inputs),
            'reasoning_levels' => $this->reasoningLevels,
            'reasoning_default' => $this->reasoningDefault,
            'reasoning_required' => $this->reasoningRequired,
            'supports_tools' => $this->supportsTools,
            'prices' => $this->prices->toArray(),
            'tool_usage_7d' => $this->toolUsage7d,
            'trend_rank' => $this->trendRank,
        ];
    }
}
