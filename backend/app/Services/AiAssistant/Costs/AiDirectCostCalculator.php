<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;

/**
 * Cost of a call to a service that reports none (Anthropic, OpenAI, spec 0456): tokens times the
 * configured prices, in dollars per million tokens. The input counts as a whole, cache reads and writes
 * included, and the output as a whole, reasoning included (see `NormalizedTokenUsage`): the cache reads
 * and writes are priced at their own rate and only the rest of the input at the plain one; every output
 * token, reasoning too, at the output price. A cache price the service does not state is the input price.
 */
final class AiDirectCostCalculator
{
    private const string TOKENS_PER_MILLION = '1000000';

    /**
     * @return string|null null when the input or the output price is missing: the cost is then unknown
     *                     and the ledger charges the reservation, flagged
     */
    public function cost(NormalizedTokenUsage $usage, ModelPrices $prices): ?string
    {
        if ($prices->input === null || $prices->output === null) {
            return null;
        }

        $plainInput = max(0, $usage->inputTokens - $usage->cacheReadTokens - $usage->cacheWriteTokens);

        $perMillion = '0';
        foreach ([
            [$plainInput, $prices->input],
            [$usage->cacheReadTokens, $prices->cacheRead ?? $prices->input],
            [$usage->cacheWriteTokens, $prices->cacheWrite ?? $prices->input],
            [$usage->outputTokens, $prices->output],
        ] as [$tokens, $price]) {
            $perMillion = AiMoney::add($perMillion, AiMoney::mul(AiMoney::from($price), $tokens));
        }

        return bcdiv($perMillion, self::TOKENS_PER_MILLION, AiMoney::SCALE);
    }
}
