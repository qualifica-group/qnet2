<?php

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

/*
| Preview of an attachment (spec 0437, AC-007): same builder as the document requests, bytes from the disk or from
| the legacy QNet for a migrated link.
*/

uses(RefreshDatabase::class);

function attachmentPreviewViewer(bool $canView = true): User
{
    Permission::findOrCreate('attachments.view');
    $user = User::factory()->create();
    if ($canView) {
        $user->givePermissionTo('attachments.view');
    }

    return $user;
}

function storedAttachment(string $mime, string $name, string $bytes): Attachment
{
    $attachment = Attachment::factory()->create(['mime_type' => $mime, 'original_name' => $name, 'path' => 'attachments/'.$name]);
    Storage::disk('local')->put($attachment->path, $bytes);

    return $attachment;
}

beforeEach(function () {
    Storage::fake('local');
    Sanctum::actingAs(attachmentPreviewViewer());
});

it('AC-007: a PDF answers its kind only', function () {
    $attachment = storedAttachment('application/pdf', 'offerta.pdf', '%PDF-1.7');

    $this->getJson("/api/attachments/{$attachment->id}/preview")->assertOk()
        ->assertJsonPath('data.kind', 'pdf')
        ->assertJsonPath('data.data_url', null);
});

it('AC-007: a text file answers its text, a CSV its cells', function () {
    $text = storedAttachment('text/plain', 'note.txt', "Prima riga\nSeconda riga");
    $csv = storedAttachment('text/csv', 'elenco.csv', "Nome;Citta\nRossi;Napoli\n");

    $this->getJson("/api/attachments/{$text->id}/preview")->assertOk()
        ->assertJsonPath('data.kind', 'text')
        ->assertJsonPath('data.text', "Prima riga\nSeconda riga");
    $this->getJson("/api/attachments/{$csv->id}/preview")->assertOk()
        ->assertJsonPath('data.kind', 'sheet')
        ->assertJsonPath('data.sheets.0.rows', [['Nome', 'Citta'], ['Rossi', 'Napoli']]);
});

it('AC-007: a file over max_bytes answers none/too_large, an unknown format none/unsupported', function () {
    config(['documents.preview.max_bytes' => 4]);
    $large = storedAttachment('text/plain', 'note.txt', 'more than four bytes');
    $zip = storedAttachment('application/zip', 'archivio.zip', 'PK');

    $this->getJson("/api/attachments/{$large->id}/preview")->assertOk()->assertJsonPath('data.reason', 'too_large');
    $this->getJson("/api/attachments/{$zip->id}/preview")->assertOk()->assertJsonPath('data.reason', 'unsupported');
});

it('AC-007: a missing stored file answers 404, and 403 without attachments.view', function () {
    $missing = Attachment::factory()->create(['mime_type' => 'text/plain', 'path' => 'attachments/missing.txt']);

    $this->getJson("/api/attachments/{$missing->id}/preview")->assertNotFound();

    Sanctum::actingAs(attachmentPreviewViewer(false));
    $this->getJson("/api/attachments/{$missing->id}/preview")->assertForbidden();
});

it('AC-007: a legacy link is read from the legacy QNet, too large when over the limit', function () {
    config(['migrations.legacy_files_base_url' => 'https://legacy.test']);
    // A new response per call: a faked stream read once is empty the second time.
    Http::fake(['legacy.test/*' => fn () => Http::response("Riga legacy\n", 200)]);
    $attachment = Attachment::factory()->legacyLink()->create(['mime_type' => 'text/plain', 'original_name' => 'legacy.txt']);

    $this->getJson("/api/attachments/{$attachment->id}/preview")->assertOk()->assertJsonPath('data.text', 'Riga legacy');

    config(['documents.preview.max_bytes' => 4]);
    $this->getJson("/api/attachments/{$attachment->id}/preview")->assertOk()->assertJsonPath('data.reason', 'too_large');
});
