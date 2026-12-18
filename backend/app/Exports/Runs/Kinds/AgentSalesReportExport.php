<?php

declare(strict_types=1);

namespace App\Exports\Runs\Kinds;

use App\Exports\AgentSalesReport\AgentSalesReportReader;
use App\Models\ExportRun;
use App\Models\User;

/**
 * The "Dettagli" and "Righe dettaglio" workbooks of the Report Vendite Agenti (spec 0365, D-9; run kinds since spec
 * 0465): state = `ids`, the offers the grid state selected when the export started, in grid order.
 */
abstract class AgentSalesReportExport extends RowLimitedExport
{
    public function __construct(private readonly AgentSalesReportReader $reader) {}

    public function estimate(ExportRun $run, User $actor): ?int
    {
        return count($run->state['ids']);
    }

    public function write(ExportRun $run, User $actor, string $path): int
    {
        $ids = array_map(intval(...), $run->state['ids']);

        $this->writeBlocks($path, $this->reader->blocks($actor, $ids));

        return count($ids);
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $blocks
     */
    abstract protected function writeBlocks(string $path, iterable $blocks): void;
}
