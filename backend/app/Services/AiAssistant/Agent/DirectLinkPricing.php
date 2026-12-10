<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiService;
use App\Enums\AiTurnErrorCode;
use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Costs\AiCallUsage;
use App\Services\AiAssistant\Costs\AiDirectCostCalculator;
use App\Services\AiAssistant\Costs\AiMoney;
use App\Services\AiAssistant\Costs\AiPriceCeiling;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;
use App\Services\AiAssistant\Prices\DirectModelPriceService;

/**
 * Anthropic and OpenAI: the price of the model is the one of the equivalent model in the public OpenRouter
 * catalog (`DirectModelPriceService`), mandatory before its first call. They price the reservation (the dearest input rate and the dearest output rate, per
 * token) and the cost of the call (`AiDirectCostCalculator`). A call that reports no tokens costs the
 * reservation, flagged: its cost is unknown, not zero.
 */
final class DirectLinkPricing implements LinkPricing
{
    private const int TOKENS_PER_MILLION = 1_000_000;

    /** @var array<string, ModelPrices> */
    private array $prices = [];

    public function __construct(private readonly AiService $service, private readonly AiDirectCostCalculator $calculator, private readonly DirectModelPriceService $catalogPrices) {}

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
     * @throws AgentModelException OpenRouter has no price for the model
     */
    private function pricesOf(string $modelId): ModelPrices
    {
        if (isset($this->prices[$modelId])) {
            return $this->prices[$modelId];
        }

        $prices = $this->catalogPrices->priceOf($this->service, $modelId);
        if ($prices === null || $prices->input === null || $prices->output === null) {
            throw new AgentModelException(AiTurnErrorCode::ModelPriceMissing);
        }

        return $this->prices[$modelId] = $prices;
    }

    /** The dearest of the prices per million tokens, as dollars per token. */
    private function perToken(?string ...$perMillion): string
    {
        $dearest = array_reduce(array_filter($perMillion, fn (?string $price): bool => $price !== null), fn (string $max, string $price): string => AiMoney::max($max, AiMoney::from($price)), '0');

        return AiMoney::divide($dearest, self::TOKENS_PER_MILLION);
    }
}
