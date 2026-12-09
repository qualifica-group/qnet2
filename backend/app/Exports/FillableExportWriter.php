<?php

declare(strict_types=1);

namespace App\Exports;

/**
 * An ExportWriter that can color single cells (spec 0453): the formats that
 * carry styles implement it, the others (CSV) are left with plain rows.
 */
interface FillableExportWriter extends ExportWriter
{
    /**
     * Write one data row, coloring the cells listed in $fills.
     *
     * @param  array<int, string|int|float|bool|null>  $cells
     * @param  array<int, array{fill: string, text: string}>  $fills  cell index => background and text color, `RRGGBB`
     */
    public function writeFilledRow(array $cells, array $fills): void;
}
