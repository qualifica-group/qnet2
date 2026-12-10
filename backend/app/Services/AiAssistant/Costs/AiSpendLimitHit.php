<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use Carbon\CarbonImmutable;

/**
 * The limit a call ran into (spec 0458): its scope, when that scope resets, the function it belongs to
 * (none until the limits of the functions exist) and whether it is zero, which no reset lifts.
 */
final readonly class AiSpendLimitHit
{
    public function __construct(
        public string $scope,
        public CarbonImmutable $resetsAt,
        public ?string $functionName,
        public bool $zero,
    ) {}
}
