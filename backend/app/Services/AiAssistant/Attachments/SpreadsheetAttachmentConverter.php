<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Attachments;

use App\Imports\Support\SpreadsheetReader;
use App\Imports\Support\SpreadsheetReaderException;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Turns an attached `.xlsx`, `.xls` or CSV into a text table for the model (spec 0456, ticket 20), with the
 * readers of the imports. Only the first sheet is read, as in the imports. The extension of `$path` selects
 * the reader.
 */
final class SpreadsheetAttachmentConverter
{
    public function __construct(private readonly SpreadsheetReader $reader = new SpreadsheetReader) {}

    /**
     * @throws SpreadsheetReaderException the file cannot be read
     */
    public function convert(string $path, string $fileName, int $maxRows): SpreadsheetTable
    {
        // Step 1: read up to the maximum, then peek one row further to know whether the sheet goes on
        $headers = [];
        $rows = [];
        $truncated = false;
        $source = $this->reader->rows($path);
        foreach ($source as $row) {
            if (count($rows) === $maxRows) {
                $truncated = true;
                break;
            }
            $headers = $headers ?: array_keys($row);
            $rows[] = array_values($row);
        }

        // openspout leaves cycles that keep the file open after an early stop (Windows cannot delete it): release them now
        unset($source);
        gc_collect_cycles();

        return new SpreadsheetTable($this->sheetName($path, $fileName), $fileName, $headers, $rows, $maxRows, $truncated);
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

            return $this->convert($path, $file->getClientOriginalName(), $maxRows);
        } finally {
            @unlink($path);
            @unlink($base);
        }
    }

    private function sheetName(string $path, string $fallback): string
    {
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'csv') {
            return $fallback;
        }

        try {
            return IOFactory::createReaderForFile($path)->listWorksheetNames($path)[0] ?? $fallback;
        } catch (Throwable) {
            return $fallback;
        }
    }
}
