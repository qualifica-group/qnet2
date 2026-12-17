<?php

declare(strict_types=1);

namespace App\Exports\Runs;

use App\Models\ExportRun;
use App\Models\User;

/**
 * One kind of data export (spec 0465, D-1): a table of config/tables.php, a report, a workbook, an archive. The
 * start endpoint validates and authorizes, then freezes its input in `ExportRun::$state`; the kind estimates how big
 * the file is (inside or outside the request) and writes it, the same way in both cases.
 */
interface ExportKind
{
    /**
     * The units the file will hold (rows, commesse, files), compared with syncLimit(); null = always in background.
     */
    public function estimate(ExportRun $run, User $actor): ?int;

    /** The largest estimate still generated inside the request (PHP-FPM ends a request at 60 s). */
    public function syncLimit(): int;

    /**
     * Writes the file of the run at the absolute `$path`, as the actor that started it.
     *
     * @return int the units written (shown as "Righe" in the list)
     */
    public function write(ExportRun $run, User $actor, string $path): int;
}
