<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Attachments;

use App\Imports\Support\SpreadsheetReader;
use App\Imports\Support\SpreadsheetReaderException;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Turns an attached `.xlsx`, `.xls` or CSV into text tables for the model (spec 0456, ticket 20), with the
 * readers of the imports. Every sheet is read, each under its own name, within one row limit for the whole
 * file: a sheet cut by the limit is marked, and a sheet the limit ran out before is only named. The extension
 * of `$path` selects the reader.
 */
final class SpreadsheetAttachmentConverter
{
    public function __construct(private readonly SpreadsheetReader $reader = new SpreadsheetReader) {}

    /**
     * @throws SpreadsheetReaderException the file cannot be read or holds no row at all
     */
    public function convert(string $path, string $fileName, int $maxRows): SpreadsheetTable
    {
        $sheets = [];
        $unread = [];
        $remaining = $maxRows;

        // shortcut: one pass over the file per sheet, so a workbook of N sheets is opened up to N times; stream the sheets in one pass if workbooks of many sheets show up
        foreach ($this->worksheetNames($path) ?: [$fileName] as $index => $name) {
            $sheet = $this->readSheet($path, $index, $name, $remaining);
            if ($sheet === null) {
                continue;
            }
            if ($remaining === 0 && $sheet->rows === [] && $sheet->truncated) {
                $unread[] = $name;

                continue;
            }
            $sheets[] = $sheet;
            $remaining -= count($sheet->rows);
        }

        if ($sheets === [] && $unread === []) {
            throw new SpreadsheetReaderException('The file has no header row.');
        }

        return new SpreadsheetTable($fileName, $sheets, $maxRows, $unread);
    }

    /**
     * The first non-blank row is the header; the rows follow up to `$limit`, and one more is peeked to know whether the sheet goes on.
     * Null for a sheet with no content at all.
     */
    private function readSheet(string $path, int $index, string $name, int $limit): ?SpreadsheetSheet
    {
        $headers = null;
        $rows = [];
        $truncated = false;
        $source = $this->reader->cells($path, null, $index);
        foreach ($source as $cells) {
            if (implode('', $cells) === '') {
                continue;
            }
            if ($headers === null) {
                $headers = $cells;

                continue;
            }
            if (count($rows) === $limit) {
                $truncated = true;
                break;
            }
            $rows[] = array_pad($cells, count($headers), '');
        }

        // openspout leaves cycles that keep the file open after an early stop (Windows cannot delete it): release them now
        unset($source);
        gc_collect_cycles();

        return $headers === null ? null : new SpreadsheetSheet($name, $headers, $rows, $truncated);
    }

    /**
     * An upload sits in a temporary file with no extension: it is copied under its own extension for the reader.
     *
     * @throws SpreadsheetReaderException the file cannot be read
     */
    public function convertUpload(UploadedFile $file, int $maxRows): SpreadsheetTable
    {
        $base = tempnam(sys_get_temp_dir(), 'ai-sheet');
        $path = $base.'.'.strtolower($file->getClientOriginalExtension());

        try {
            copy((string) $file->getRealPath(), $path);
            // the copy is made with the umask of the process: only this process may read an upload while it is parsed
            chmod($path, 0600);

            return $this->convert($path, $file->getClientOriginalName(), $maxRows);
        } finally {
            @unlink($path);
            @unlink($base);
        }
    }

    /**
     * The sheet names of the workbook, in order; none for a CSV (the file name stands in) or a file the reader cannot list.
     *
     * @return list<string>
     */
    private function worksheetNames(string $path): array
    {
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'csv') {
            return [];
        }

        try {
            return array_values(IOFactory::createReaderForFile($path)->listWorksheetNames($path));
        } catch (Throwable) {
            return [];
        }
    }
}
