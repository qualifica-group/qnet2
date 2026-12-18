<?php

declare(strict_types=1);

namespace App\Exports\Runs\Kinds;

use App\Exports\ChartOfAccounts\ChartOfAccountsExporter;
use App\Models\ExportRun;
use App\Models\User;

/** The whole chart of accounts in the import layout (spec 0349, 0465); the format is the run's. */
final class ChartOfAccountsExport extends RowLimitedExport
{
    public function __construct(private readonly ChartOfAccountsExporter $exporter) {}

    public function estimate(ExportRun $run, User $actor): ?int
    {
        return $this->exporter->rowCount($actor);
    }

    public function write(ExportRun $run, User $actor, string $path): int
    {
        return $this->exporter->write($run->format, $path, $actor);
    }
}
