<?php

declare(strict_types=1);

namespace App\Services\FilePreview;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

/**
 * Loads only the top-left cells a preview shows, so a large spreadsheet is never read whole into memory.
 */
final class PreviewReadFilter implements IReadFilter
{
    public function __construct(private readonly int $maxRows, private readonly int $maxColumns) {}

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return $row <= $this->maxRows && Coordinate::columnIndexFromString($columnAddress) <= $this->maxColumns;
    }
}
