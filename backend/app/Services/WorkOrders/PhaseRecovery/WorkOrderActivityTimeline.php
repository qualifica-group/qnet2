<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\PhaseRecovery;

use Carbon\CarbonImmutable;

/**
 * The phase-relevant history of one commessa (spec 0459, D-7), answering what
 * it looked like at a given moment: the value of the last entry before it, else
 * the previous value of the first entry after it, else the value it holds now.
 */
final class WorkOrderActivityTimeline
{
    private const string FORCE_CLOSED = 'is_force_closed';

    private const string STATUS = 'work_order_workflow_status_id';

    /**
     * @param  array<int, PhaseActivityEntry>  $entries  chronological
     * @param  array<int, int>  $currentSupervisorIds
     */
    public function __construct(
        public readonly int $workOrderId,
        public readonly array $entries,
        private readonly array $currentSupervisorIds,
        private readonly bool $currentlyForceClosed,
        private readonly ?int $currentStatusId,
    ) {}

    public function hadSupervisorsAt(CarbonImmutable $at): bool
    {
        $value = $this->valueAt(PhaseActivityEntry::SUPERVISORS, $at, PhaseActivityEntry::SUPERVISORS, $this->currentSupervisorIds);

        return PhaseActivityEntry::supervisorIds([PhaseActivityEntry::SUPERVISORS => $value]) !== [];
    }

    public function wasForceClosedAt(CarbonImmutable $at): bool
    {
        return (bool) $this->valueAt(PhaseActivityEntry::FORCE_CLOSE, $at, self::FORCE_CLOSED, $this->currentlyForceClosed);
    }

    public function statusAt(CarbonImmutable $at): ?int
    {
        $value = $this->valueAt(PhaseActivityEntry::STATUS, $at, self::STATUS, $this->currentStatusId);

        return $value === null ? null : (int) $value;
    }

    /** The last forced closure of a commessa still closed now: the one its current phase came from. */
    public function isFinalClosure(PhaseActivityEntry $entry): bool
    {
        if (! $this->currentlyForceClosed) {
            return false;
        }

        $last = null;
        foreach ($this->entries as $candidate) {
            if ($candidate->kind === PhaseActivityEntry::FORCE_CLOSE) {
                $last = $candidate;
            }
        }

        return $last?->id === $entry->id;
    }

    public function hasForcedClosureAround(CarbonImmutable $at, int $seconds): bool
    {
        foreach ($this->entries as $entry) {
            if ($entry->kind === PhaseActivityEntry::FORCE_CLOSE && abs($entry->at->diffInSeconds($at)) <= $seconds) {
                return true;
            }
        }

        return false;
    }

    private function valueAt(string $kind, CarbonImmutable $at, string $key, mixed $current): mixed
    {
        $before = null;

        foreach ($this->entries as $entry) {
            if ($entry->kind !== $kind || ! array_key_exists($key, $entry->new)) {
                continue;
            }

            if ($entry->at->lessThanOrEqualTo($at)) {
                $before = $entry;

                continue;
            }

            // The first entry after the moment: without one before, its previous value is the one held then.
            return $before !== null ? $before->new[$key] : ($entry->old[$key] ?? $current);
        }

        return $before === null ? $current : $before->new[$key];
    }
}
