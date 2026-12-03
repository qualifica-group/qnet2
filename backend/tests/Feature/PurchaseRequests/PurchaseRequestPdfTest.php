<?php

declare(strict_types=1);

use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestLineStatus as LineStatus;
use App\Models\PurchaseRequestLineStatusLabel;
use App\Models\Role;
use App\Models\RoleFieldPermission;
use App\Models\User;
use App\Tables\PurchaseRequests\PurchaseRequestColumnCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

// spec 0441 — GET /api/purchase-requests/{purchaseRequest}/pdf, fixed printout.

uses(RefreshDatabase::class);

function purchaseRequestPdfText(string $docx): string
{
    $path = tempnam(sys_get_temp_dir(), 'rdapdf').'.docx';
    file_put_contents($path, $docx);
    $zip = new ZipArchive;
    $zip->open($path);
    $xml = (string) $zip->getFromName('word/document.xml');
    $zip->close();
    unlink($path);

    return html_entity_decode(strip_tags(str_replace('</w:p>', "\n", $xml)));
}

it('AC-001: 200 application/pdf named after the request, with subject, company and every line description', function (): void {
    $request = purchaseRequestWithLines([LineStatus::PendingApproval, LineStatus::Approved], ['subject' => 'Carta & toner']);
    $request->lines[0]->update(['description' => 'Risma A4']);
    $request->lines[1]->update(['description' => 'Toner nero']);
    $convertedDocx = captureDocxToPdfConversion();
    Sanctum::actingAs(purchaseRequestUserWith(['view', 'viewAll']));

    $response = $this->get("/api/purchase-requests/{$request->id}/pdf")->assertOk();
    $text = purchaseRequestPdfText($convertedDocx());

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toContain("RDA-{$request->id}.pdf")
        ->and($response->streamedContent())->toStartWith('%PDF-')
        ->and($text)->toContain('Carta & toner', $request->company->denomination, 'Risma A4', 'Toner nero');
});

it('AC-002: anonymous is 401, a user who cannot see the request is 403, an unknown id is 404', function (): void {
    $request = purchaseRequestWithLines();
    captureDocxToPdfConversion();

    $this->getJson("/api/purchase-requests/{$request->id}/pdf")->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());
    $this->getJson("/api/purchase-requests/{$request->id}/pdf")->assertForbidden();

    Sanctum::actingAs(purchaseRequestUserWith(['view']));
    $this->getJson("/api/purchase-requests/{$request->id}/pdf")->assertForbidden();

    Sanctum::actingAs(purchaseRequestUserWith(['view', 'viewAll']));
    $this->getJson('/api/purchase-requests/999999/pdf')->assertNotFound();
});

it('AC-003: every line is printed in position order with its status and the code of its order', function (): void {
    app()->setLocale('en');
    $request = purchaseRequestWithLines([LineStatus::Rejected, LineStatus::Ordered, LineStatus::OnHold]);
    $request->lines->each(fn ($line, int $index) => $line->update(['description' => "Line-{$index}"]));
    $order = purchaseOrderWithLines(PurchaseOrderStatus::Draft, 1, ['number' => 41, 'year' => 2026]);
    $order->lines()->first()->forceFill(['purchase_request_line_id' => $request->lines[1]->id])->save();
    $convertedDocx = captureDocxToPdfConversion();
    Sanctum::actingAs(purchaseRequestUserWith(['view', 'viewAll']));

    $this->get("/api/purchase-requests/{$request->id}/pdf", ['Accept-Language' => 'en'])->assertOk();
    $text = purchaseRequestPdfText($convertedDocx());

    expect(strpos($text, 'Line-0'))->toBeLessThan(strpos($text, 'Line-1'))
        ->and(strpos($text, 'Line-1'))->toBeLessThan(strpos($text, 'Line-2'))
        ->and($text)->toContain('41/2026');

    foreach ([LineStatus::Rejected, LineStatus::Ordered, LineStatus::OnHold] as $status) {
        expect($text)->toContain(PurchaseRequestLineStatusLabel::query()->where('system_key', $status->value)->value('name') ?? $status->label());
    }
});

it('AC-004: a field hidden by the field permissions is printed neither as label nor as value', function (): void {
    $request = purchaseRequestWithLines([LineStatus::PendingApproval], ['subject' => 'Visible subject', 'notes' => 'Secret-notes']);
    $user = purchaseRequestUserWith(['view', 'viewAll']);
    $role = Role::create(['name' => 'buyer']);
    $user->assignRole($role);
    RoleFieldPermission::query()->create([
        'role_id' => $role->id, 'resource' => 'purchase-requests', 'field' => 'notes',
        'visible' => false, 'editable' => false, 'required' => false,
    ]);
    $convertedDocx = captureDocxToPdfConversion();
    Sanctum::actingAs($user);

    $this->get("/api/purchase-requests/{$request->id}/pdf")->assertOk();
    $text = purchaseRequestPdfText($convertedDocx());

    expect($text)->toContain('Visible subject')
        ->not->toContain('Secret-notes')
        ->not->toContain(__('purchase_request_pdf.fields.notes'));
});

it('AC-005: the purchase-requests row actions offer the pdf download to whoever can view', function (): void {
    $action = collect(PurchaseRequestColumnCatalog::actions())->firstWhere('key', 'pdf');

    expect($action)->not->toBeNull()
        ->and($action['permission'])->toBe('purchase-requests.view')
        ->and($action['type'])->toBe('action');
});
