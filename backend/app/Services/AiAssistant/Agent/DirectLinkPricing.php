<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiService;
use App\Enums\AiTurnErrorCode;
use App\Models\AiDirectModelPrice;
use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Costs\AiCallUsage;
use App\Services\AiAssistant\Costs\AiDirectCostCalculator;
use App\Services\AiAssistant\Costs\AiMoney;
use App\Services\AiAssistant\Costs\AiPriceCeiling;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;

/**
 * Anthropic and OpenAI (spec 0456, story 36): the prices of the model saved on the settings page are mandatory
 * before its first call. They price the reservation (the dearest input rate and the dearest output rate, per
 * token) and the cost of the call (`AiDirectCostCalculator`). A call that reports no tokens costs the
 * reservation, flagged: its cost is unknown, not zero.
 */
final class DirectLinkPricing implements LinkPricing
{
    private const int TOKENS_PER_MILLION = 1_000_000;

    /** @var array<string, ModelPrices> */
    private array $prices = [];

    public function __construct(private readonly AiService $service, private readonly AiDirectCostCalculator $calculator) {}

    public function ceiling(string $modelId): AiPriceCeiling
    {
        $prices = $this->pricesOf($modelId);

        return new AiPriceCeiling(
            $this->perToken($prices->input, $prices->cacheRead, $prices->cacheWrite),
            $this->perToken($prices->output, $prices->reasoning),
        );
    }

    public function routing(AiPriceCeiling $ceiling): array
    {
        return [];
    }

    public function usage(string $modelId, ?string $provider, NormalizedTokenUsage $usage, ?string $returnedModelId = null): AiCallUsage
    {
        $known = $usage->inputTokens + $usage->outputTokens > 0;
        $cost = $known ? $this->calculator->cost($usage, $this->pricesOf($modelId)) : null;

        return AiCallUsage::fromNormalized($returnedModelId ?? $modelId, $provider, new NormalizedTokenUsage(
            $usage->inputTokens, $usage->outputTokens, $usage->cacheReadTokens, $usage->cacheWriteTokens, $usage->reasoningTokens, $cost,
        ));
    }

    /**
     * @throws AgentModelException no input and output price saved for the model
     */
    private function pricesOf(string $modelId): ModelPrices
    {
        if (isset($this->prices[$modelId])) {
            return $this->prices[$modelId];
        }

        $row = AiDirectModelPrice::query()->where('service', $this->service->value)->where('model_id', $modelId)->first();
        if ($row === null || $row->input_usd_per_million === null || $row->output_usd_per_million === null) {
            throw new AgentModelException(AiTurnErrorCode::ModelPriceMissing);
        }

        return $this->prices[$modelId] = new ModelPrices(
            $row->input_usd_per_million, $row->output_usd_per_million, $row->cache_read_usd_per_million,
            $row->cache_write_usd_per_million, $row->reasoning_usd_per_million,
        );
    }

    /** The dearest of the prices per million tokens, as dollars per token. */
    private function perToken(?string ...$perMillion): string
    {
        $dearest = array_reduce(array_filter($perMillion, fn (?string $price): bool => $price !== null), fn (string $max, string $price): string => AiMoney::max($max, AiMoney::from($price)), '0');

        return AiMoney::divide($dearest, self::TOKENS_PER_MILLION);
    }
}
