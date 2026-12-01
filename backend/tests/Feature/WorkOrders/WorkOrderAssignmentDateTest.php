<?php

declare(strict_types=1);

use App\Models\Quote;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Notifications\AssignmentNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

// Task 428419: adding a Responsabile sets the commessa's "Data di assegnazione" to today, as the
// legacy did. Spec 0438: the date is the commessa's own `assignment_date`, on every commessa.

uses(RefreshDatabase::class);

beforeEach(function () {
    // 23:30 UTC on Nov 13 is already Nov 14 in the office.
    Carbon::setTestNow(Carbon::parse('2026-11-13 23:30:00', 'UTC'));
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * A commessa of a category without any flexible field.
 */
function assignmentDateWorkOrder(?string $date = null): WorkOrder
{
    return WorkOrder::factory()->create([
        'quote_id' => Quote::factory()->create()->id,
        'type' => 'processing',
        'assignment_date' => $date,
    ]);
}

function assignmentDateOf(WorkOrder $workOrder): ?string
{
    return $workOrder->fresh()->assignment_date?->toDateString();
}

it('sets the assignment date to the office day when a Responsabile is added, whatever the category', function () {
    $workOrder = assignmentDateWorkOrder();
    Sanctum::actingAs(workOrderUserWith(['view', 'update']));

    $this->patchJson("/api/work-orders/{$workOrder->id}", ['supervisor_ids' => [User::factory()->create()->id]])
        ->assertOk()
        ->assertJsonPath('data.assignment_date', '2026-11-14');

    expect(assignmentDateOf($workOrder))->toBe('2026-11-14')
        ->and($workOrder->fresh()->attribute_values)->toBeNull();
});

it('moves an older assignment date forward on every new Responsabile, as the legacy', function () {
    $first = User::factory()->create();
    $workOrder = assignmentDateWorkOrder('2026-10-01');
    $workOrder->supervisors()->sync([$first->id]);
    Sanctum::actingAs(workOrderUserWith(['view', 'update']));

    $this->patchJson("/api/work-orders/{$workOrder->id}", ['supervisor_ids' => [$first->id, User::factory()->create()->id]])->assertOk();

    expect(assignmentDateOf($workOrder))->toBe('2026-11-14');
});

it('leaves the date alone when no Responsabile is added', function () {
    $kept = User::factory()->create();
    $removed = User::factory()->create();
    $workOrder = assignmentDateWorkOrder('2026-10-01');
    $workOrder->supervisors()->sync([$kept->id, $removed->id]);
    Sanctum::actingAs(workOrderUserWith(['view', 'update']));

    $this->patchJson("/api/work-orders/{$workOrder->id}", ['supervisor_ids' => [$kept->id]])->assertOk();
    $this->patchJson("/api/work-orders/{$workOrder->id}", ['title' => 'Rinominata'])->assertOk();

    expect(assignmentDateOf($workOrder))->toBe('2026-10-01');
});

it('keeps a date typed by hand in the same save', function () {
    $workOrder = assignmentDateWorkOrder('2026-10-01');
    Sanctum::actingAs(workOrderUserWith(['view', 'update']));

    $this->patchJson("/api/work-orders/{$workOrder->id}", [
        'supervisor_ids' => [User::factory()->create()->id],
        'assignment_date' => '2026-11-02',
    ])->assertOk();

    expect(assignmentDateOf($workOrder))->toBe('2026-11-02');
});

it('sets the date when the commessa is born with a Responsabile, unless one is typed', function () {
    Sanctum::actingAs(workOrderUserWith(['create', 'view']));
    // Each line belongs to one commessa only: a fresh offer per creation.
    $payload = function (array $supervisorIds, array $extra = []): array {
        $quote = Quote::factory()->create();

        return [
            ...workOrderRequiredFields(),
            'quote_id' => $quote->id,
            'title' => 'Commessa',
            'type' => 'processing',
            'supervisor_ids' => $supervisorIds,
            ...$extra,
        ];
    };

    $withSupervisor = $this->postJson('/api/work-orders', $payload([User::factory()->create()->id]))->assertCreated();
    $withoutSupervisor = $this->postJson('/api/work-orders', $payload([]))->assertCreated();
    $typed = $this->postJson('/api/work-orders', $payload([User::factory()->create()->id], ['assignment_date' => '2026-11-01']))->assertCreated();

    expect($withSupervisor->json('data.assignment_date'))->toBe('2026-11-14')
        ->and($withoutSupervisor->json('data.assignment_date'))->toBeNull()
        ->and($typed->json('data.assignment_date'))->toBe('2026-11-01');
});

it('leaves a system write (legacy migration) alone', function () {
    $workOrder = assignmentDateWorkOrder();
    Sanctum::actingAs(workOrderUserWith(['view', 'update']));

    AssignmentNotifier::muted(fn () => $this->patchJson("/api/work-orders/{$workOrder->id}", ['supervisor_ids' => [User::factory()->create()->id]])->assertOk());

    expect(assignmentDateOf($workOrder))->toBeNull();
});

it('shows the new date in the grid row returned by the Responsabili cell edit', function () {
    $workOrder = assignmentDateWorkOrder();
    Sanctum::actingAs(workOrderUserWith(['viewAny', 'update']));

    $response = $this->patchJson("/api/tables/work-orders/rows/{$workOrder->id}", [
        'column' => 'supervisors',
        'value' => [User::factory()->create()->id],
    ])->assertOk();

    expect($response->json('data.assignment_date'))->toStartWith('2026-11-14');
});

it('edits and clears the date from the form and from the grid cell (spec 0438 AC-002/AC-003)', function () {
    $workOrder = assignmentDateWorkOrder('2026-10-01');
    Sanctum::actingAs(workOrderUserWith(['viewAny', 'view', 'update']));

    $this->patchJson("/api/work-orders/{$workOrder->id}", ['assignment_date' => 'not-a-date'])->assertUnprocessable()->assertJsonValidationErrors('assignment_date');
    // A year like 0024 is a typo (user decision 2026-11-30), from the form and from the cell alike.
    $this->patchJson("/api/work-orders/{$workOrder->id}", ['assignment_date' => '0024-10-14'])->assertUnprocessable()->assertJsonValidationErrors('assignment_date');
    $this->patchJson("/api/tables/work-orders/rows/{$workOrder->id}", ['column' => 'assignment_date', 'value' => '0206-05-07'])->assertUnprocessable();
    expect(assignmentDateOf($workOrder))->toBe('2026-10-01');
    $this->patchJson("/api/work-orders/{$workOrder->id}", ['assignment_date' => '2026-10-20'])->assertOk();
    expect(assignmentDateOf($workOrder))->toBe('2026-10-20');

    $this->patchJson("/api/tables/work-orders/rows/{$workOrder->id}", ['column' => 'assignment_date', 'value' => '2026-10-25'])->assertOk();
    expect(assignmentDateOf($workOrder))->toBe('2026-10-25');

    $this->patchJson("/api/work-orders/{$workOrder->id}", ['assignment_date' => null])->assertOk();
    expect(assignmentDateOf($workOrder))->toBeNull();
});

it('offers the date as an editable field only to who may write the commessa', function () {
    $workOrder = assignmentDateWorkOrder();

    Sanctum::actingAs(workOrderUserWith(['view', 'update']));
    $writer = $this->getJson("/api/work-orders/{$workOrder->id}")->assertOk();

    Sanctum::actingAs(workOrderUserWith(['view']));
    $reader = $this->getJson("/api/work-orders/{$workOrder->id}")->assertOk();

    expect($writer->json('permissions.fields.assignment_date.editable'))->toBeTrue()
        ->and($reader->json('permissions.fields.assignment_date.editable'))->toBeFalse()
        ->and($reader->json('permissions.fields.assignment_date.visible'))->toBeTrue();
});

it('rolls the column back and forth (spec 0438, D-1)', function () {
    $steps = migrationStepsFrom('2026_12_29_100000_add_assignment_date_to_work_orders_table.php');

    expect(Artisan::call('migrate:rollback', ['--step' => $steps]))->toBe(0)
        ->and(Schema::hasColumn('work_orders', 'assignment_date'))->toBeFalse()
        ->and(Artisan::call('migrate'))->toBe(0)
        ->and(Schema::hasColumn('work_orders', 'assignment_date'))->toBeTrue();
});
