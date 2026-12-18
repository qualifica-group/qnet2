<?php

declare(strict_types=1);

namespace App\Exports\Runs\Kinds;

use App\DataObjects\TimeEntries\TimeEntryFilterData;
use App\Models\ExportRun;
use App\Models\User;

/** "All active users" report (spec 0444): state = the validated filters F, without `user_id`. */
final class TimeEntriesActiveUsersExport extends TimeEntriesExport
{
    public function estimate(ExportRun $run, User $actor): ?int
    {
        return $this->service->activeUsersRows($this->filter($run));
    }

    public function write(ExportRun $run, User $actor, string $path): int
    {
        $export = $this->service->activeUsers($this->filter($run));
        $this->save($export['spreadsheet'], $path);

        return $export['rows'];
    }

    private function filter(ExportRun $run): TimeEntryFilterData
    {
        return TimeEntryFilterData::fromValidated($run->state);
    }
}
