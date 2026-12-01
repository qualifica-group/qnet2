<?php

declare(strict_types=1);

namespace App\DataObjects\TimeEntries;

/**
 * One working day of a person that falls short of its expected minutes
 * (spec 0444, D-6): the "Giorni da verificare" sheet of the control export.
 */
final readonly class TimeEntryControlDayData
{
    /**
     * @param  list<string>  $absenceNames
     */
    public function __construct(
        public string $date,
        public int $expectedMinutes,
        public int $trackedMinutes,
        public array $absenceNames,
        public ?string $note,
    ) {}

    public function missingMinutes(): int
    {
        return max(0, $this->expectedMinutes - $this->trackedMinutes);
    }

    public function hasNoEntries(): bool
    {
        return $this->trackedMinutes === 0;
    }
}
