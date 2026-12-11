<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiTurnErrorCode;
use App\Services\AiAssistant\Model\ModelResponse;
use Carbon\CarbonInterface;
use RuntimeException;

/**
 * A cap of the turn (model calls, tool calls, duration) was reached. `callMade` tells that a spending limit
 * stopped the turn after the cost of a model call that was made, not before it; `response` is then what that
 * call answered, already paid for.
 */
final class AgentTurnLimitException extends RuntimeException
{
    public function __construct(
        public readonly AiTurnErrorCode $errorCode,
        public readonly bool $callMade = false,
        public readonly ?CarbonInterface $resetsAt = null,
        public readonly ?string $functionName = null,
        public readonly ?ModelResponse $response = null,
    ) {
        parent::__construct('The turn reached a cap.');
    }
}
