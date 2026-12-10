<?php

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

    expect($table->sheet)->toBe($sheetName)
        ->and($table->headers)->toBe(['Code', 'Customer'])
        ->and($table->rows)->toHaveCount(5)
        ->and($table->rows[0])->toBe(['C1', 'Rossi'])
        ->and($table->truncated)->toBeFalse()
        ->and($table->toText())->toContain('Sheet "'.$sheetName.'"', '| Code | Customer |', '| C5 | Gialli |')
        ->and($table->toText())->not->toContain('truncated');
    unlink($path);
})->with([
    'xlsx' => ['xlsx', 'Commesse'],
    'xls' => ['xls', 'Commesse'],
    'csv (no sheet: the file name stands in)' => ['csv', 'elenco.csv'],
]);

it('stops at the maximum number of rows and declares it in the text and in the data', function (string $extension) use ($orders) {
    $path = writeAttachmentFixture($extension, $orders);

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'elenco.'.$extension, 3);

    expect($table->rows)->toHaveCount(3)
        ->and($table->rows[2])->toBe(['C3', 'Verdi'])
        ->and($table->truncated)->toBeTrue()
        ->and($table->toText())->toContain('Truncated: only the first 3 rows are shown')
        ->and($table->toText())->not->toContain('Neri')
        ->and($table->toArray())->toBe([
            'sheet' => $table->sheet,
            'rows_shown' => 3,
            'max_rows' => 3,
            'truncated' => true,
            'other_sheets' => 0,
        ]);
    unlink($path);
})->with(['xlsx', 'xls', 'csv']);

it('does not declare truncation when the sheet has exactly the maximum number of rows', function () use ($orders) {
    $path = writeAttachmentFixture('xlsx', $orders);

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'elenco.xlsx', 5);

    expect($table->rows)->toHaveCount(5)->and($table->truncated)->toBeFalse();
    unlink($path);
});

it('keeps a cell with a pipe or a line break on one table row', function () {
    $path = writeAttachmentFixture('xlsx', [['Note'], ["a|b\nc"]]);

    $text = (new SpreadsheetAttachmentConverter)->convert($path, 'n.xlsx', 10)->toText();

    expect($text)->toContain('| a\\|b c |');
    unlink($path);
});

it('counts the sheets after the first one, which are not read, and says so in the text', function () {
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->setTitle('Commesse')->fromArray([['Code'], ['C1']]);
    $spreadsheet->createSheet()->setTitle('Archivio')->fromArray([['Code'], ['Z9']]);
    $path = sys_get_temp_dir().'/'.uniqid('attachment-', true).'.xlsx';
    (new XlsxWriter($spreadsheet))->save($path);
    $spreadsheet->disconnectWorksheets();

    $table = (new SpreadsheetAttachmentConverter)->convert($path, 'elenco.xlsx', 10);

    expect($table->sheet)->toBe('Commesse')
        ->and($table->otherSheets)->toBe(1)
        ->and($table->toArray()['other_sheets'])->toBe(1)
        ->and($table->toText())->toContain('Only the first sheet was read: 1 other sheet(s) of the file were not read.')
        ->and($table->toText())->not->toContain('Z9');
    unlink($path);
});

it('has no other sheets in a CSV or in a workbook with one sheet', function () use ($orders) {
    foreach (['csv', 'xlsx'] as $extension) {
        $path = writeAttachmentFixture($extension, $orders);

        expect((new SpreadsheetAttachmentConverter)->convert($path, 'elenco.'.$extension, 10)->otherSheets)->toBe(0);
        unlink($path);
    }
});
