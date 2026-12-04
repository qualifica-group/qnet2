<?php

use App\Imports\Support\SpreadsheetRecords;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

// Bug 2026-12-04 (spec 0430 D-6): the consultant's xlsx computes TOTALE COSTO MENSILE with a formula
// (=J2+K2+L2); the reader took the formula text, so every row failed with "Importo non numerico".
uses(RefreshDatabase::class);

/**
 * An xlsx like the one Excel saves: amounts as numbers, the total as a formula with
 * its computed value stored next to it, binary noise included (821.9799999999999).
 */
function payrollFormulaXlsx(): string
{
    $path = tempnam(sys_get_temp_dir(), 'payroll-formula').'.xlsx';
    $writer = new XlsxWriter;
    $writer->openToFile($path);
    $writer->addRow(Row::fromValues(PAYROLL_HEADER));
    $writer->addRow(Row::fromValues([
        1, 'Alfa Srl', PAYROLL_TAX_A, 'Rossi', 'Maria', '21/03/2025', '', 10, 2026, 628.79, 190.54, 2.65, 77, '=O2/M2', '=J2+K2+L2',
    ]));
    $writer->close();

    // openspout writes formulas without a cached value: add the ones Excel stores.
    $zip = new ZipArchive;
    $zip->open($path);
    $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
    $sheet = str_replace(
        ['<f>O2/M2</f>', '<f>J2+K2+L2</f>'],
        ['<f>O2/M2</f><v>10.675064935064935</v>', '<f>J2+K2+L2</f><v>821.9799999999999</v>'],
        $sheet,
    );
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $zip->close();

    return $path;
}

it('reads the saved value of a formula cell, rounded off its binary noise', function () {
    $records = (new SpreadsheetRecords)->read(payrollFormulaXlsx());

    expect($records[2][14])->toBe('821.98')
        ->and($records[2][13])->toBe('10.6750649351')
        ->and($records[2][9])->toBe('628.79');
});

it('previews an xlsx whose total is a formula without errors', function () {
    payrollSetUp();
    $file = UploadedFile::fake()->createWithContent('costs.xlsx', (string) file_get_contents(payrollFormulaXlsx()));

    $data = payrollImport(payrollImporterUser(), $file, true)->assertOk()->json('data');

    expect($data['errors'])->toBe([])
        ->and($data['period'])->toBe('2026-10')
        ->and($data['summary']['total_cost'])->toEqual(821.98);
});
