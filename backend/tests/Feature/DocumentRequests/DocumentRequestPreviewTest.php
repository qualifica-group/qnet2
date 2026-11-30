<?php

use App\Models\DocumentRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/*
| Preview of an uploaded file (spec 0437): AC-002.
*/

uses(RefreshDatabase::class);

const PREVIEW_FILE_URL = 'https://files.test/signed/preview?sig=SECRET';

function previewPath(int $requestId, int $documentId): string
{
    return "/api/document-requests/{$requestId}/documents/{$documentId}/preview";
}

/** The request's only file (id 101) becomes a file of the given type. */
function previewRequestWith(string $mime, string $name): DocumentRequest
{
    $request = documentRequestWithFiles(documentRequestWorkOrder(), ['status' => 'in_progress']);
    $snapshot = $request->snapshot;
    $snapshot['items'][0]['documents'][0]['mime_type'] = $mime;
    $snapshot['items'][0]['documents'][0]['original_name'] = $name;
    $request->forceFill(['snapshot' => $snapshot])->save();

    return $request;
}

/** DocumentiOk hands out the temporary URL, the file host serves $bytes. */
function fakePreviewFile(string $bytes): void
{
    Http::fake([
        DR_BASE_URL.'/*' => Http::response(['data' => ['url' => PREVIEW_FILE_URL, 'expires_in' => 300]], 200),
        'files.test/*' => Http::response($bytes, 200),
    ]);
}

function previewDocx(string $text): string
{
    $path = tempnam(sys_get_temp_dir(), 'docx');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'.$text.'</w:t></w:r></w:p></w:body></w:document>');
    $zip->close();
    $bytes = (string) file_get_contents($path);
    unlink($path);

    return $bytes;
}

function previewXlsx(): string
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet()->setTitle('Costi');
    $sheet->fromArray([['Voce', 'Importo'], ['Affitto', 1234.5]]);
    $sheet->getStyle('B2')->getNumberFormat()->setFormatCode('#,##0.00');
    $sheet->setCellValue('B3', '=B2*2');
    $spreadsheet->createSheet()->setTitle('Note')->setCellValue('A1', 'Ok');
    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    (new Xlsx($spreadsheet))->save($path);
    $bytes = (string) file_get_contents($path);
    unlink($path);

    return $bytes;
}

beforeEach(function () {
    documentRequestConnection();
    Sanctum::actingAs(documentRequestUserWith(['view']));
});

it('AC-002: a PDF or a browser image answers its kind without calling DocumentiOk', function (string $mime, string $kind) {
    Http::fake();
    $request = previewRequestWith($mime, 'file');

    $this->getJson(previewPath($request->id, 101))->assertOk()
        ->assertJsonPath('data.kind', $kind)
        ->assertJsonPath('data.data_url', null);

    Http::assertNothingSent();
})->with([
    'pdf' => ['application/pdf', 'pdf'],
    'png' => ['image/png', 'image'],
    'jpeg' => ['image/jpeg', 'image'],
]);

it('AC-002: an unknown format answers none/unsupported without calling DocumentiOk', function () {
    Http::fake();
    $request = previewRequestWith('application/zip', 'archivio.zip');

    $this->getJson(previewPath($request->id, 101))->assertOk()
        ->assertJsonPath('data.kind', 'none')
        ->assertJsonPath('data.reason', 'unsupported');

    Http::assertNothingSent();
});

it('AC-002: a Word file answers its text', function () {
    fakePreviewFile(previewDocx('Ragione sociale ACME'));
    $request = previewRequestWith('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'visura.docx');

    $this->getJson(previewPath($request->id, 101))->assertOk()
        ->assertJsonPath('data.kind', 'text')
        ->assertJsonPath('data.text', 'Ragione sociale ACME')
        ->assertJsonPath('data.truncated', false);
});

it('AC-002: a long text is cut at max_text_chars', function () {
    config(['documents.preview.max_text_chars' => 5]);
    fakePreviewFile('Testo lungo');
    $request = previewRequestWith('text/plain', 'note.txt');

    $this->getJson(previewPath($request->id, 101))->assertOk()
        ->assertJsonPath('data.text', 'Testo')
        ->assertJsonPath('data.truncated', true);
});

it('AC-002: a damaged Word file answers none/unreadable', function () {
    fakePreviewFile('not a zip');
    $request = previewRequestWith('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'rotto.docx');

    $this->getJson(previewPath($request->id, 101))->assertOk()
        ->assertJsonPath('data.kind', 'none')
        ->assertJsonPath('data.reason', 'unreadable');
});

it('AC-002: an Excel file answers its sheets with formatted values and saved formula results', function () {
    fakePreviewFile(previewXlsx());
    $request = previewRequestWith('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'costi.xlsx');

    $data = $this->getJson(previewPath($request->id, 101))->assertOk()->json('data');

    expect($data['kind'])->toBe('sheet')
        ->and($data['truncated'])->toBeFalse()
        ->and(array_column($data['sheets'], 'name'))->toBe(['Costi', 'Note'])
        ->and($data['sheets'][0]['rows'])->toBe([['Voce', 'Importo'], ['Affitto', '1,234.50'], ['', '2469']])
        ->and($data['sheets'][1]['rows'])->toBe([['Ok']]);
});

it('AC-002: sheets, rows and columns past the limits are cut and flagged', function () {
    config(['documents.preview.max_sheets' => 1, 'documents.preview.max_sheet_rows' => 1, 'documents.preview.max_sheet_columns' => 1]);
    fakePreviewFile(previewXlsx());
    $request = previewRequestWith('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'costi.xlsx');

    $data = $this->getJson(previewPath($request->id, 101))->assertOk()->json('data');

    expect($data['truncated'])->toBeTrue()
        ->and($data['sheets'])->toHaveCount(1)
        ->and($data['sheets'][0]['rows'])->toBe([['Voce']])
        ->and($data['sheets'][0]['truncated'])->toBeTrue();
});

it('AC-002: a CSV file answers one sheet', function () {
    fakePreviewFile("Nome;Citta\nRossi;Napoli\n");
    $request = previewRequestWith('text/csv', 'elenco.csv');

    $data = $this->getJson(previewPath($request->id, 101))->assertOk()->json('data');

    expect($data['kind'])->toBe('sheet')
        ->and($data['sheets'][0]['rows'])->toBe([['Nome', 'Citta'], ['Rossi', 'Napoli']]);
});

it('AC-002: a HEIC photo is converted to a JPEG data URL, or answers none/unreadable', function () {
    $png = imagecreatetruecolor(2, 2);
    ob_start();
    imagepng($png);
    fakePreviewFile((string) ob_get_clean());
    $request = previewRequestWith('image/heic', 'foto.heic');

    expect($this->getJson(previewPath($request->id, 101))->assertOk()->json('data.data_url'))->toStartWith('data:image/jpeg;base64,');

    fakePreviewFile('not an image');
    $this->getJson(previewPath($request->id, 101))->assertOk()->assertJsonPath('data.reason', 'unreadable');
});

it('AC-002: a file larger than max_bytes answers none/too_large', function () {
    config(['documents.preview.max_bytes' => 4]);
    fakePreviewFile('more than four bytes');
    $request = previewRequestWith('text/plain', 'note.txt');

    $this->getJson(previewPath($request->id, 101))->assertOk()
        ->assertJsonPath('data.kind', 'none')
        ->assertJsonPath('data.reason', 'too_large');
});

it('AC-002: a document outside the snapshot answers 404, and 403 without view', function () {
    Http::fake();
    $request = previewRequestWith('application/pdf', 'file.pdf');

    $this->getJson(previewPath($request->id, 999))->assertNotFound()->assertJsonPath('success', false);

    Sanctum::actingAs(documentRequestUserWith(['review']));
    $this->getJson(previewPath($request->id, 101))->assertForbidden();

    Http::assertNothingSent();
});

it('AC-002: DocumentiOk failures answer 502', function () {
    Http::fake([DR_BASE_URL.'/*' => Http::response([], 500)]);
    $request = previewRequestWith('text/plain', 'note.txt');

    $this->getJson(previewPath($request->id, 101))->assertStatus(502)->assertJsonPath('success', false);
});
