<?php

declare(strict_types=1);

namespace App\Exports\Runs\Kinds;

use App\Services\TimeEntries\TimeEntryExportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * The xlsx workbooks of the segnatempo (spec 0122, 0444; run kinds since spec 0465): the validated filters frozen
 * in the run's state are what the workbook is built from.
 */
abstract class TimeEntriesExport extends RowLimitedExport
{
    public function __construct(protected readonly TimeEntryExportService $service) {}

    protected function save(Spreadsheet $spreadsheet, string $path): void
    {
        (new Xlsx($spreadsheet))->save($path);
    }
}
