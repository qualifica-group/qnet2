<?php

declare(strict_types=1);

namespace App\Exports\Runs\Kinds;

use App\Exports\AbsenceBalances\AbsenceBalanceOverviewExporter;
use App\Models\ExportRun;
use App\Models\User;

/** The HR balance overview (spec 0304 D-3, 0465): state = `year` and the overview `filters`; the format is the run's. */
final class AbsenceBalancesExport extends RowLimitedExport
{
    public function __construct(private readonly AbsenceBalanceOverviewExporter $exporter) {}

    public function estimate(ExportRun $run, User $actor): ?int
    {
        return $this->exporter->rowCount($run->state['filters']);
    }

    public function write(ExportRun $run, User $actor, string $path): int
    {
        return $this->exporter->write($run->format, $path, (int) $run->state['year'], $run->state['filters']);
    }
}
