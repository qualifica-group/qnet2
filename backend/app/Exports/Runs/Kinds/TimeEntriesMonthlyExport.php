<?php

declare(strict_types=1);

namespace App\Exports\Runs\Kinds;

use App\Models\ExportRun;
use App\Models\User;

/** Monthly sheet of the people (`time-entries.exportMonthly`): state = `month`, `year`, `user_ids`. */
final class TimeEntriesMonthlyExport extends TimeEntriesExport
{
    public function estimate(ExportRun $run, User $actor): ?int
    {
        return $this->service->monthlyRows(...$this->arguments($run));
    }

    public function write(ExportRun $run, User $actor, string $path): int
    {
        $export = $this->service->monthly(...$this->arguments($run));
        $this->save($export['spreadsheet'], $path);

        return $export['rows'];
    }

    /**
     * @return array{month: int, year: int, userIds: list<int>}
     */
    private function arguments(ExportRun $run): array
    {
        return [
            'month' => (int) $run->state['month'],
            'year' => (int) $run->state['year'],
            'userIds' => array_values(array_map(intval(...), $run->state['user_ids'] ?? [])),
        ];
    }
}
