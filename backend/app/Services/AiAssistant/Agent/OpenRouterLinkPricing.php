<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiTurnErrorCode;
use App\Services\AiAssistant\Costs\AiCallUsage;
use App\Services\AiAssistant\Costs\AiPriceCeiling;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;
use App\Services\AiAssistant\Settings\OpenRouterCatalog;
use App\Services\AiAssistant\Settings\OpenRouterCatalogUnavailableException;

/**
 * OpenRouter (spec 0433, D-7): the highest price of the endpoints the routing allows prices the reservation and
 * goes to OpenRouter as `provider.max_price`; the cost is the one the call reports in `usage.cost`.
 */
final readonly class OpenRouterLinkPricing implements LinkPricing
{
    public function __construct(private OpenRouterCatalog $catalog, private bool $zdrOnly) {}

    public function ceiling(string $modelId): AiPriceCeiling
    {
        try {
            return $this->catalog->priceCeiling($modelId, $this->zdrOnly);
        } catch (OpenRouterCatalogUnavailableException) {
            throw new AgentModelException(AiTurnErrorCode::ModelUnavailable);
        }
    }

    public function routing(AiPriceCeiling $ceiling): array
    {
        return ['max_price' => $ceiling->maxPrice()];
    }

    public function usage(string $modelId, ?string $provider, NormalizedTokenUsage $usage, ?string $returnedModelId = null): AiCallUsage
    {
        return AiCallUsage::fromNormalized($returnedModelId ?? $modelId, $provider, $usage);
    }
}
