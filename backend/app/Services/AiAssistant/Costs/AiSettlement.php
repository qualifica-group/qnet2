<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Models\AiCostEntry;

/**
 * Result of settling a reservation. `limit` is the limit now passed (the turn must close with
 * `limit_reached`), else null; `limitReached` is its scope, "person" or "total".
 */
final readonly class AiSettlement
{
    public function __construct(
        public AiCostEntry $entry,
        public ?string $limitReached,
        public ?AiSpendLimitHit $limit = null,
    ) {}
}
