<?php

declare(strict_types=1);

namespace App\Exports\Runs\Kinds;

use App\DataObjects\TimeEntries\TimeEntryFilterData;
use App\Models\ExportRun;
use App\Models\User;

/** "Hours of a person in a period" (`time-entries.export`): state = the validated filters F. */
final class TimeEntriesFilteredExport extends TimeEntriesExport
{
    public function estimate(ExportRun $run, User $actor): ?int
    {
        return $this->service->filteredRows($this->filter($run), $actor);
    }

    public function write(ExportRun $run, User $actor, string $path): int
    {
        $export = $this->service->filtered($this->filter($run), $actor);
        $this->save($export['spreadsheet'], $path);

        return $export['rows'];
    }

    private function filter(ExportRun $run): TimeEntryFilterData
    {
        return TimeEntryFilterData::fromValidated($run->state);
    }
}
