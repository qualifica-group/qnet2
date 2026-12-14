<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\PhaseRecovery;

use App\Enums\WorkOrderWorkPhase;
use Carbon\CarbonImmutable;

/** One phase change rebuilt from the qnet-2 history (spec 0459, D-7), keyed for an idempotent write. */
final readonly class RecoveredPhaseChange
{
    public function __construct(
        public string $sourceKey,
        public ?WorkOrderWorkPhase $from,
        public WorkOrderWorkPhase $to,
        public CarbonImmutable $at,
        public ?int $causerId,
    ) {}
}
