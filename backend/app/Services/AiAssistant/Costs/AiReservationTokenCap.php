<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Services\AiAssistant\Catalog\ModelDescriptor;

/**
 * Output tokens the cost reservation is priced with. Reasoning tokens are billed as output and count under
 * `max_tokens`, so the cap is the turn's maximum output (reasoning included), never that plus a reasoning
 * allowance; a model that cannot produce so much lowers it.
 */
final class AiReservationTokenCap
{
    public static function outputTokens(ModelDescriptor $model, int $turnMaxOutputTokens): int
    {
        return $model->maxOutputTokens === null ? $turnMaxOutputTokens : min($turnMaxOutputTokens, $model->maxOutputTokens);
    }
}
