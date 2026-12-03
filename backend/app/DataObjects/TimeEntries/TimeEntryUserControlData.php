<?php

declare(strict_types=1);

namespace App\DataObjects\TimeEntries;

use App\Models\User;

/**
 * One active user's line of the control export (spec 0444, D-4/D-5), over
 * the checked days of the period. `trackedMinutes` counts every entry of the
 * period, `nonWorkingTrackedMinutes` the part logged on non-working days:
 * coverage and difference use the working-day share only, as the team pulse.
 * `linkedEntryCount` counts the entries tied to a task or a work order.
 */
final readonly class TimeEntryUserControlData
{
    /**
     * @param  list<TimeEntryControlDayData>  $daysToCheck
     */
    public function __construct(
        public User $user,
        public int $baseTargetMinutes,
        public int $workingDays,
        public int $trackedDays,
        public int $absenceMinutes,
        public int $expectedMinutes,
        public int $trackedMinutes,
        public int $nonWorkingTrackedMinutes,
        public int $entryCount,
        public int $linkedEntryCount,
        public ?string $lastEntryDate,
        public array $daysToCheck,
    ) {}

    public function workingTrackedMinutes(): int
    {
        return $this->trackedMinutes - $this->nonWorkingTrackedMinutes;
    }

    public function differenceMinutes(): int
    {
        return $this->workingTrackedMinutes() - $this->expectedMinutes;
    }

    /**
     * Null when nothing was expected (no working day, or all absent).
     */
    public function coverageRatio(): ?float
    {
        return $this->expectedMinutes > 0 ? $this->workingTrackedMinutes() / $this->expectedMinutes : null;
    }

    /**
     * Null when the person has no entry in the report.
     */
    public function linkedEntryRatio(): ?float
    {
        return $this->entryCount > 0 ? $this->linkedEntryCount / $this->entryCount : null;
    }

    public function daysWithoutEntries(): int
    {
        return count(array_filter($this->daysToCheck, static fn (TimeEntryControlDayData $day): bool => $day->hasNoEntries()));
    }

    public function daysUnderTarget(): int
    {
        return count($this->daysToCheck) - $this->daysWithoutEntries();
    }

    public function needsCheck(): bool
    {
        return $this->daysToCheck !== [];
    }
}
