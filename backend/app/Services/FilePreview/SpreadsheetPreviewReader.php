<?php

declare(strict_types=1);

namespace App\Services\FilePreview;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\IReader;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

/**
 * Cells of an Excel, OpenDocument or CSV file for the preview (spec 0437, D-3), read with PhpSpreadsheet. Only the
 * first `max_sheets` sheets and `max_sheet_rows` x `max_sheet_columns` cells are loaded; values are shown as the file
 * formats them, and a formula shows its saved result (formulas are never computed here).
 */
class SpreadsheetPreviewReader
{
    private const array READER_TYPES = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'Xlsx',
        'application/vnd.ms-excel' => 'Xls',
        'application/vnd.oasis.opendocument.spreadsheet' => 'Ods',
        'text/csv' => 'Csv',
    ];

    /**
     * @return array{sheets: list<array{name: string, rows: list<list<string>>, truncated: bool}>, truncated: bool}
     *
     * @throws UnreadableDocumentException when the file cannot be read
     */
    public function read(string $bytes, string $mime): array
    {
        $type = self::READER_TYPES[$mime] ?? throw new UnreadableDocumentException('Unsupported spreadsheet.');
        $path = tempnam(sys_get_temp_dir(), 'qnpv');
        if ($path === false) {
            throw new UnreadableDocumentException('No temporary file available.');
        }

        try {
            file_put_contents($path, $bytes);

            return $this->load($this->reader($type), $path);
        } catch (UnreadableDocumentException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new UnreadableDocumentException('The spreadsheet cannot be read.');
        } finally {
            @unlink($path);
        }
    }

    private function reader(string $type): IReader
    {
        $reader = IOFactory::createReader($type);
        if ($reader instanceof Csv) {
            $reader->setInputEncoding(Csv::GUESS_ENCODING);
        }
        $reader->setReadEmptyCells(false);

        return $reader;
    }

    /**
     * @return array{sheets: list<array{name: string, rows: list<list<string>>, truncated: bool}>, truncated: bool}
     */
    private function load(IReader $reader, string $path): array
    {
        // Step 1: sizes of every sheet, without loading the cells
        $maxSheets = (int) config('documents.preview.max_sheets');
        $maxRows = (int) config('documents.preview.max_sheet_rows');
        $maxColumns = (int) config('documents.preview.max_sheet_columns');
        $infos = $reader->listWorksheetInfo($path);
        $shown = array_slice($infos, 0, $maxSheets);

        // Step 2: load only the cells shown
        $reader->setLoadSheetsOnly(array_column($shown, 'worksheetName'));
        $reader->setReadFilter(new PreviewReadFilter($maxRows, $maxColumns));
        $spreadsheet = $reader->load($path);

        // Step 3: one table of formatted strings per sheet
        $sheets = [];
        foreach ($shown as $info) {
            $sheet = $spreadsheet->getSheetByName($info['worksheetName']);
            if ($sheet === null) {
                continue;
            }
            $sheets[] = [
                'name' => $info['worksheetName'],
                'rows' => $this->rows($sheet, $maxRows, $maxColumns),
                'truncated' => $info['totalRows'] > $maxRows || $info['totalColumns'] > $maxColumns,
            ];
        }
        $spreadsheet->disconnectWorksheets();

        return ['sheets' => $sheets, 'truncated' => count($infos) > $maxSheets];
    }

    /**
     * @return list<list<string>>
     */
    private function rows(Worksheet $sheet, int $maxRows, int $maxColumns): array
    {
        $lastRow = min($sheet->getHighestDataRow(), $maxRows);
        $lastColumn = min(Coordinate::columnIndexFromString($sheet->getHighestDataColumn()), $maxColumns);
        $rows = [];
        for ($row = 1; $row <= $lastRow; $row++) {
            $cells = [];
            for ($column = 1; $column <= $lastColumn; $column++) {
                $cell = $sheet->cellExists([$column, $row]) ? $sheet->getCell([$column, $row]) : null;
                $cells[] = $cell === null ? '' : $this->value($cell);
            }
            $rows[] = $cells;
        }

        return $rows;
    }

    private function value(Cell $cell): string
    {
        if (! $cell->isFormula()) {
            return (string) $cell->getFormattedValue();
        }

        $saved = $cell->getOldCalculatedValue();
        if ($saved === null || is_array($saved)) {
            return '';
        }

        return NumberFormat::toFormattedString($saved, $cell->getStyle()->getNumberFormat()->getFormatCode() ?? NumberFormat::FORMAT_GENERAL);
    }
}
