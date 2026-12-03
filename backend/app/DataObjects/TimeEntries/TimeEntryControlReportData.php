<?php

declare(strict_types=1);

namespace App\DataObjects\TimeEntries;

/**
 * The filtered report of all users (spec 0444): the requested period, the
 * part of it actually checked (D-3: days after today excluded, null when the
 * whole period is in the future), whether filters beyond the period narrowed
 * it, and one line per active user.
 */
final readonly class TimeEntryControlReportData
{
    /**
     * @param  list<TimeEntryUserControlData>  $users
     */
    public function __construct(
        public TimeEntryPeriod $period,
        public ?TimeEntryPeriod $checkedPeriod,
        public array $users,
        public bool $isFiltered = false,
    ) {}
}
