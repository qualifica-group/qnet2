<?php

declare(strict_types=1);

namespace App\Exports\Runs\Kinds;

use App\Exports\Runs\ExportKind;

/**
 * An export measured in rows: it stays inside the request up to `exports.sync_max_rows` (spec 0465, D-2).
 */
abstract class RowLimitedExport implements ExportKind
{
    public function syncLimit(): int
    {
        return (int) config('exports.sync_max_rows');
    }
}
