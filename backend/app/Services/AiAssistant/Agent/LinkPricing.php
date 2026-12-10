<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Services\AiAssistant\Costs\AiCallUsage;
use App\Services\AiAssistant\Costs\AiPriceCeiling;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;

/**
 * How the calls of one model of the chain are priced (spec 0456): the ceiling the reservation is made with,
 * what it adds to the request, and the usage the ledger books. OpenRouter reports its own cost; Anthropic and
 * OpenAI cost tokens times the prices saved on the settings page.
 */
interface LinkPricing
{
    /**
     * @throws AgentModelException the price of the model is unknown
     */
    public function ceiling(string $modelId): AiPriceCeiling;

    /**
     * @return array<string, mixed> merged into the `routing` block of the request
     */
    public function routing(AiPriceCeiling $ceiling): array;

    /**
     * @param  string  $modelId  the model asked for: the one the price is saved for
     * @param  string|null  $returnedModelId  the id the service answered with (an alias becomes a dated id); only the register keeps it
     */
    public function usage(string $modelId, ?string $provider, NormalizedTokenUsage $usage, ?string $returnedModelId = null): AiCallUsage;
}
