<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Prices;

use App\Enums\AiService;
use App\Services\AiAssistant\Catalog\ModelPrices;

/**
 * Prices per model of the direct services, dollars per million tokens. Nobody types them: the price of a
 * model of Anthropic or OpenAI is the one of the equivalent model in the public OpenRouter catalog. The cost
 * of a call on a direct service is tokens times these prices; OpenRouter reports its own cost.
 */
class DirectModelPriceService
{
    public function __construct(private readonly OpenRouterPublicPrices $publicPrices) {}

    /**
     * Null is «prezzo non disponibile» (not listed, variable price, service without a direct price or
     * catalog unreachable with nothing cached): the model cannot be chosen and a call on it fails.
     */
    public function priceOf(AiService $service, string $modelId): ?ModelPrices
    {
        return $this->publicPrices->forModel($service, $modelId);
    }

    /**
     * The prices of many models with one read of the public list (a catalog asks once, not once per model), keyed by
     * model id and null for «prezzo non disponibile»; null as a whole when the list cannot be read.
     *
     * @param  list<string>  $modelIds
     * @return array<string, ModelPrices|null>|null
     */
    public function pricesOf(AiService $service, array $modelIds): ?array
    {
        return $this->publicPrices->forModels($service, $modelIds);
    }

    /**
     * The given models of a direct service that have no price; OpenRouter models are never in the list.
     *
     * @param  list<string>  $modelIds
     * @return list<string>
     */
    public function unavailable(AiService $service, array $modelIds): array
    {
        if ($service === AiService::OpenRouter) {
            return [];
        }

        return array_values(array_filter($modelIds, fn (string $id): bool => $this->priceOf($service, $id) === null));
    }
}
