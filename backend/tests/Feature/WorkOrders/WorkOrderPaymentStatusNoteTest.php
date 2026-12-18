<?php

use App\Models\Note;
use App\Models\Product;
use App\Models\WorkOrder;
use App\Models\WorkOrderLinePayment;
use App\Models\WorkOrderPaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

/**
 * Every payment status change of a commessa's lines is written as a note on
 * the commessa (user request 2026-12-17, as the legacy QNet did): one note
 * per save, authored by the actor, in the actor's language.
 */
uses(RefreshDatabase::class);

function workOrderStatusNotes(WorkOrder $workOrder)
{
    return Note::query()
        ->where('notable_type', $workOrder->getMorphClass())
        ->where('notable_id', $workOrder->id)
        ->get();
}

it('writes the status change of one line as a note authored by the actor, with product, old and new status', function () {
    $workOrder = WorkOrder::factory()->create();
    $line = contractDataLine($workOrder, 'consultancy', 500);
    Product::query()->whereKey($line->product_id)->update(['name' => 'Corso <Sicurezza>']);
    $deposit = WorkOrderPaymentStatus::factory()->create(['name' => 'Acconto']);
    $paid = WorkOrderPaymentStatus::factory()->create(['name' => 'Saldato']);
    $actor = workOrderPaymentsUserWith(['managePayments']);
    Sanctum::actingAs($actor);
    $url = "/api/work-orders/{$workOrder->id}/contract-data/lines/{$line->id}";

    $this->withHeader('Accept-Language', 'it')
        ->patchJson($url, ['work_order_payment_status_id' => $deposit->id])->assertOk();
    $this->withHeader('Accept-Language', 'it')
        ->patchJson($url, ['work_order_payment_status_id' => $paid->id])->assertOk();

    $notes = workOrderStatusNotes($workOrder)->sortBy('id')->values();

    expect($notes)->toHaveCount(2)
        ->and($notes[0]->user_id)->toBe($actor->id)
        ->and($notes[0]->body)->toBe('<p>Stato pagamento modificato:</p><ul><li>Corso &lt;Sicurezza&gt;: Nessuno stato → <strong>Acconto</strong></li></ul>')
        ->and($notes[1]->body)->toContain('Corso &lt;Sicurezza&gt;: Acconto → <strong>Saldato</strong>');
});

it('writes no note when the status does not change', function () {
    $workOrder = WorkOrder::factory()->create();
    $line = contractDataLine($workOrder, 'consultancy', 500);
    $status = WorkOrderPaymentStatus::factory()->create();
    WorkOrderLinePayment::factory()->create([
        'work_order_id' => $workOrder->id, 'quote_line_id' => $line->id, 'work_order_payment_status_id' => $status->id,
    ]);
    Sanctum::actingAs(workOrderPaymentsUserWith(['managePayments']));
    $url = "/api/work-orders/{$workOrder->id}/contract-data/lines/{$line->id}";

    $this->patchJson($url, ['has_unpaid' => true, 'payment_agreement' => 'Two instalments'])->assertOk();
    $this->patchJson($url, ['work_order_payment_status_id' => $status->id])->assertOk();

    expect(workOrderStatusNotes($workOrder))->toBeEmpty();
});

it('writes clearing the status as a change to no status', function () {
    $workOrder = WorkOrder::factory()->create();
    $line = contractDataLine($workOrder, 'consultancy', 500);
    $status = WorkOrderPaymentStatus::factory()->create(['name' => 'Saldato']);
    WorkOrderLinePayment::factory()->create([
        'work_order_id' => $workOrder->id, 'quote_line_id' => $line->id, 'work_order_payment_status_id' => $status->id,
    ]);
    Sanctum::actingAs(workOrderPaymentsUserWith(['managePayments']));

    $this->patchJson("/api/work-orders/{$workOrder->id}/contract-data/lines/{$line->id}", ['work_order_payment_status_id' => null])
        ->assertOk();

    expect(workOrderStatusNotes($workOrder)->sole()->body)->toContain('Saldato → <strong>No status</strong>');
});

it('writes ONE note for a bulk save, listing only the lines whose status changed', function () {
    $workOrder = WorkOrder::factory()->create();
    $first = contractDataLine($workOrder, 'consultancy', 500);
    $second = contractDataLine($workOrder, 'consultancy', 300);
    $already = contractDataLine($workOrder, 'consultancy', 100);
    foreach (['Alfa' => $first, 'Beta' => $second, 'Gamma' => $already] as $name => $line) {
        Product::query()->whereKey($line->product_id)->update(['name' => $name]);
    }
    $paid = WorkOrderPaymentStatus::factory()->create(['name' => 'Saldato']);
    WorkOrderLinePayment::factory()->create([
        'work_order_id' => $workOrder->id, 'quote_line_id' => $already->id, 'work_order_payment_status_id' => $paid->id,
    ]);
    Sanctum::actingAs(workOrderPaymentsUserWith(['managePayments']));

    $this->patchJson("/api/work-orders/{$workOrder->id}/contract-data/lines", [
        'quote_line_ids' => [$first->id, $second->id, $already->id],
        'work_order_payment_status_id' => $paid->id,
    ])->assertOk();

    $body = workOrderStatusNotes($workOrder)->sole()->body;

    expect(substr_count($body, '<li>'))->toBe(2)
        ->and($body)->toContain('Alfa: No status → <strong>Saldato</strong>')
        ->and($body)->toContain('Beta: No status → <strong>Saldato</strong>')
        ->and($body)->not->toContain('Gamma');
});

it('writes no note when the payment save is refused', function () {
    $workOrder = WorkOrder::factory()->create();
    $line = contractDataLine($workOrder, 'consultancy', 500);
    $status = WorkOrderPaymentStatus::factory()->create();
    Sanctum::actingAs(workOrderPaymentsUserWith(['viewContractData']));

    $this->patchJson("/api/work-orders/{$workOrder->id}/contract-data/lines/{$line->id}", ['work_order_payment_status_id' => $status->id])
        ->assertForbidden();

    expect(workOrderStatusNotes($workOrder))->toBeEmpty();
});
