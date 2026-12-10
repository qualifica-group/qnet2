<?php

use App\Imports\Support\SpreadsheetReader;
use App\Services\AiAssistant\Attachments\SpreadsheetAttachmentConverter;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls as XlsWriter;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Tests\TestCase;

uses(TestCase::class);

/**
 * @param  array<int, array<int, string>>  $rows  header first, then data rows
 */
function writeAttachmentFixture(string $extension, array $rows): string
{
    $path = sys_get_temp_dir().'/'.uniqid('attachment-', true).'.'.$extension;

    if ($extension === 'csv') {
        file_put_contents($path, implode("\n", array_map(fn (array $row): string => implode(',', $row), $rows))."\n");

        return $path;
    }

    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet()->setTitle('Commesse');
    foreach ($rows as $rowIndex => $row) {
        foreach ($row as $columnIndex => $value) {
            $sheet->setCellValue([$columnIndex + 1, $rowIndex + 1], $value);
        }
    }
    $writer = $extension === 'xls' ? new XlsWriter($spreadsheet) : new XlsxWriter($spreadsheet);
    $writer->save($path);
    $spreadsheet->disconnectWorksheets();

    return $path;
}

$orders = [['Code', 'Customer'], ['C1', 'Rossi'], ['C2', 'Bianchi'], ['C3', 'Verdi'], ['C4', 'Neri'], ['C5', 'Gialli']];

it('turns a sheet into a text table with sheet name, headers and rows', function (string $extension, string $sheetName) use ($orders) {
    $path = writeAttachmentFixture($extension, $orders);

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'elenco.'.$extension, 10);

    expect($table->sheets)->toHaveCount(1)
        ->and($table->sheets[0]->name)->toBe($sheetName)
        ->and($table->sheets[0]->headers)->toBe(['Code', 'Customer'])
        ->and($table->sheets[0]->rows)->toHaveCount(5)
        ->and($table->sheets[0]->rows[0])->toBe(['C1', 'Rossi'])
        ->and($table->sheets[0]->truncated)->toBeFalse()
        ->and($table->toText())->toContain('Sheet "'.$sheetName.'"', '| Code | Customer |', '| C5 | Gialli |')
        ->and($table->toText())->not->toContain('runcated');
    unlink($path);
})->with([
    'xlsx' => ['xlsx', 'Commesse'],
    'xls' => ['xls', 'Commesse'],
    'csv (no sheet: the file name stands in)' => ['csv', 'elenco.csv'],
]);

it('stops at the maximum number of rows and declares it in the text and in the data', function (string $extension) use ($orders) {
    $path = writeAttachmentFixture($extension, $orders);

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'elenco.'.$extension, 3);

    expect($table->sheets[0]->rows)->toHaveCount(3)
        ->and($table->sheets[0]->rows[2])->toBe(['C3', 'Verdi'])
        ->and($table->sheets[0]->truncated)->toBeTrue()
        ->and($table->toText())->toContain('Truncated: only the first 3 rows are shown')
        ->and($table->toText())->not->toContain('Neri')
        ->and($table->toArray())->toBe([
            'sheet' => $table->sheets[0]->name,
            'rows_shown' => 3,
            'max_rows' => 3,
            'truncated' => true,
            'other_sheets' => 0,
            'truncated_sheets' => [$table->sheets[0]->name],
            'unread_sheets' => [],
        ]);
    unlink($path);
})->with(['xlsx', 'xls', 'csv']);

it('does not declare truncation when the sheet has exactly the maximum number of rows', function () use ($orders) {
    $path = writeAttachmentFixture('xlsx', $orders);

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'elenco.xlsx', 5);

    expect($table->sheets[0]->rows)->toHaveCount(5)->and($table->sheets[0]->truncated)->toBeFalse();
    unlink($path);
});

it('keeps a cell with a pipe or a line break on one table row', function () {
    $path = writeAttachmentFixture('xlsx', [['Note'], ["a|b\nc"]]);

    $text = (new SpreadsheetAttachmentConverter)->convert($path, 'n.xlsx', 10)->toText();

    expect($text)->toContain('| a\\|b c |');
    unlink($path);
});

/** @param  array<string, list<list<string>>>  $sheets  rows by sheet name, header first */
function writeWorkbookFixture(string $extension, array $sheets): string
{
    $spreadsheet = new Spreadsheet;
    $spreadsheet->removeSheetByIndex(0);
    foreach ($sheets as $name => $rows) {
        $spreadsheet->createSheet()->setTitle($name)->fromArray($rows);
    }
    $path = sys_get_temp_dir().'/'.uniqid('attachment-', true).'.'.$extension;
    ($extension === 'xls' ? new XlsWriter($spreadsheet) : new XlsxWriter($spreadsheet))->save($path);
    $spreadsheet->disconnectWorksheets();

    return $path;
}

it('reads every sheet of a workbook, each under its own name', function (string $extension) {
    $path = writeWorkbookFixture($extension, ['Commesse' => [['Code'], ['C1']], 'Archivio' => [['Code', 'Year'], ['Z9', '2024']]]);

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'elenco.'.$extension, 10);

    expect(array_map(fn ($sheet) => $sheet->name, $table->sheets))->toBe(['Commesse', 'Archivio'])
        ->and($table->unreadSheets)->toBe([])
        ->and($table->toText())->toContain('Sheet "Commesse"', '| C1 |', 'Sheet "Archivio"', '| Z9 | 2024 |')
        ->and($table->toArray())->toMatchArray(['sheet' => 'Commesse, Archivio', 'rows_shown' => 2, 'truncated' => false, 'other_sheets' => 0]);
    unlink($path);
})->with(['xlsx', 'xls']);

it('shares the row limit among the sheets and names the ones it did not reach', function () {
    $path = writeWorkbookFixture('xlsx', [
        'Prima' => [['Code'], ['A1'], ['A2']],
        'Seconda' => [['Code'], ['B1'], ['B2'], ['B3']],
        'Terza' => [['Code'], ['C1']],
        'Vuota' => [[]],
    ]);

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'elenco.xlsx', 4);

    expect(array_map(fn ($sheet) => count($sheet->rows), $table->sheets))->toBe([2, 2])
        ->and($table->sheets[1]->truncated)->toBeTrue()
        ->and($table->unreadSheets)->toBe(['Terza'])
        ->and($table->toText())->toContain('Truncated: only the first 2 rows are shown', 'Sheets not read: "Terza"')
        ->and($table->toText())->not->toContain('B3')->not->toContain('C1')
        ->and($table->toArray())->toMatchArray(['rows_shown' => 4, 'truncated' => true, 'other_sheets' => 1, 'truncated_sheets' => ['Seconda'], 'unread_sheets' => ['Terza']]);
    unlink($path);
});

it('keeps the header of a file with no data row', function (string $extension) {
    $path = writeAttachmentFixture($extension, [['Code', 'Customer']]);

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'vuoto.'.$extension, 10);

    expect($table->sheets[0]->headers)->toBe(['Code', 'Customer'])
        ->and($table->sheets[0]->rows)->toBe([])
        ->and($table->toText())->toContain('| Code | Customer |');
    unlink($path);
})->with(['csv', 'xlsx']);

it('has no other sheets in a CSV or in a workbook with one sheet', function () use ($orders) {
    foreach (['csv', 'xlsx'] as $extension) {
        $path = writeAttachmentFixture($extension, $orders);

        expect((new SpreadsheetAttachmentConverter)->convert($path, 'elenco.'.$extension, 10)->unreadSheets)->toBe([]);
        unlink($path);
    }
});

it('reads the rows of an xls after blank rows and declares the truncation by the non-blank rows only', function () {
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet()->setTitle('Commesse');
    $sheet->fromArray(['Code'], null, 'A1');
    foreach ([5 => 'C1', 8 => 'C2', 20 => 'C3', 30 => 'C4'] as $row => $code) {
        $sheet->setCellValue('A'.$row, $code);
    }
    $path = sys_get_temp_dir().'/'.uniqid('attachment-', true).'.xls';
    (new XlsWriter($spreadsheet))->save($path);
    $spreadsheet->disconnectWorksheets();

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'elenco.xls', 3);

    expect($table->sheets[0]->rows)->toBe([['C1'], ['C2'], ['C3']])
        ->and($table->sheets[0]->truncated)->toBeTrue();
    unlink($path);
});

it('reads a duration cell of an xlsx as hours, minutes and seconds', function () {
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray(['Time'], null, 'A1');
    $sheet->setCellValue('A2', 1.5);
    $sheet->getStyle('A2')->getNumberFormat()->setFormatCode('[h]:mm:ss');
    $path = sys_get_temp_dir().'/'.uniqid('attachment-', true).'.xlsx';
    (new XlsxWriter($spreadsheet))->save($path);
    $spreadsheet->disconnectWorksheets();

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'durate.xlsx', 10);

    expect($table->sheets[0]->rows)->toBe([['36:00:00']]);
    unlink($path);
});

it('reads a date cell of an xls as a date and not as the serial number', function () {
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray(['Day'], null, 'A1');
    $sheet->setCellValue('A2', 45292);
    $sheet->getStyle('A2')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
    $path = sys_get_temp_dir().'/'.uniqid('attachment-', true).'.xls';
    (new XlsWriter($spreadsheet))->save($path);
    $spreadsheet->disconnectWorksheets();

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'date.xls', 10);

    expect($table->sheets[0]->rows)->toBe([['2024-01-01 00:00:00']]);
    unlink($path);
});

it('keeps a formula of an xls as text, never evaluated, for attachments and imports alike', function () {
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray(['A', 'B', 'Sum'], null, 'A1');
    $sheet->fromArray([2, 3], null, 'A2');
    $sheet->setCellValue('C2', '=A2+B2');
    $path = sys_get_temp_dir().'/'.uniqid('attachment-', true).'.xls';
    (new XlsWriter($spreadsheet))->save($path);
    $spreadsheet->disconnectWorksheets();

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'formula.xls', 10);
    $imported = iterator_to_array((new SpreadsheetReader)->cells($path, 10));

    expect($table->sheets[0]->rows)->toBe([['2', '3', '=A2+B2']])
        ->and($imported[1])->toBe(['2', '3', '=A2+B2']);
    unlink($path);
});

it('reads a CSV separated by semicolons into its columns', function () {
    $path = sys_get_temp_dir().'/'.uniqid('attachment-', true).'.csv';
    file_put_contents($path, "Code;Customer\nC1;Rossi\n");

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'elenco.csv', 10);

    expect($table->sheets[0]->headers)->toBe(['Code', 'Customer'])
        ->and($table->sheets[0]->rows)->toBe([['C1', 'Rossi']]);
    unlink($path);
});
