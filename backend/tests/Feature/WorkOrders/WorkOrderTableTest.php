<?php

use App\Enums\WorkOrderType;
use App\Models\Contract;
use App\Models\ExportRun;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\Registry;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// ---------------------------------------------------------------------------
// columns config — AC-040
// ---------------------------------------------------------------------------

it('GET /api/tables/work-orders/columns declares the columns, status non-sortable + set filter (AC-040, spec 0149 AC-011)', function () {
    $actor = workOrderUserWith(['viewAny']);
    Sanctum::actingAs($actor);

    $data = $this->getJson('/api/tables/work-orders/columns')->assertOk()->json('data');

    // Spec 0322 appends `work_order_workflow_status` (REQUIREMENT CHANGED); spec 0358 D-14 adds `renewal_number` after `contract_expiry_date` (REQUIREMENT CHANGED).
    // Spec 0395 (REQUIREMENT CHANGED): `status` is the working phase, the hidden `work_phase` column is gone.
    // REQUIREMENT CHANGED (user directive 2026-11-17): `line_payment_statuses` ("Stato pagamento") appended.
    // REQUIREMENT CHANGED (user request 2026-11-27): the legacy "Ultima Nota"/"U.N. Responsabile" appended.
    $ids = collect($data['columns'])->pluck('id')->all();
    // REQUIREMENT CHANGED (spec 0438): `assignment_date` right after `callback_date`.
    // REQUIREMENT CHANGED (spec 0447): the offer's company, sites and business function appended last.
    // REQUIREMENT CHANGED (user request 2026-12-04): the offer's `commercial`, `commercial_partner`, `reporter` right after `registry`.
    // REQUIREMENT CHANGED (spec 0459, D-6): the phase dates `planned_at`, `closed_at`, `terminated_at` after the last-note ones.
    expect($ids)->toBe(['id', 'code', 'title', 'contract_number', 'quote', 'contract_expiry_date', 'renewal_number', 'registry', 'commercial', 'commercial_partner', 'reporter', 'type', 'callback_date', 'assignment_date', 'is_force_closed', 'status', 'completion_percentage', 'created_at', 'updated_at', 'start_date', 'supervisors', 'participants', 'work_order_workflow_status', 'line_payment_statuses', 'last_note_at', 'supervisor_last_note_at', 'planned_at', 'closed_at', 'terminated_at', 'company', 'company_site', 'operational_site', 'business_function']);

    $columns = collect($data['columns'])->keyBy('id');
    expect($columns['status']['sortable'])->toBeFalse()
        ->and($columns['status']['filterType'])->toBe('set')
        ->and($columns['status']['type'])->toBe('badge')
        ->and($columns['completion_percentage']['type'])->toBe('number')
        ->and($columns['completion_percentage']['sortable'])->toBeTrue()
        // REQUIREMENT CHANGED (user request 2026-12-19): the percentage is filtered by condition.
        ->and($columns['completion_percentage']['filterable'])->toBeTrue()
        ->and($columns['completion_percentage']['filterType'])->toBe('number')
        ->and($columns['type']['filterType'])->toBe('set')
        ->and($columns['is_force_closed']['filterType'])->toBe('set')
        ->and($columns['contract_number']['filterType'])->toBe('text')
        ->and($columns['quote']['filterType'])->toBe('text')
        ->and($columns['registry']['filterType'])->toBe('set')
        ->and($columns['registry']['editable'] ?? false)->toBeFalse()
        ->and($columns['contract_expiry_date']['type'])->toBe('date')
        ->and($columns['contract_expiry_date']['filterType'])->toBe('date')
        ->and($columns['contract_expiry_date']['sortable'])->toBeTrue()
        ->and($columns['contract_expiry_date']['hasFilterValues'])->toBeFalse()
        ->and($columns['contract_expiry_date']['editable'] ?? false)->toBeFalse()
        // REQUIREMENT CHANGED (2026-11-17): the hidden `id` joins the quick search, exact numeric match only (SearchesByIdNotLegacyId).
        ->and($data['searchable'])->toEqualCanonicalizing(['id', 'code', 'title', 'contract_number', 'registry']);
});

it('the quick search also matches an exact numeric work order id, never a partial one', function () {
    $actor = workOrderUserWith(['viewAny', 'view']);
    $target = WorkOrder::factory()->create(['id' => 16341, 'code' => 'COM-20084', 'title' => 'Target']);
    $partial = WorkOrder::factory()->create(['id' => 163410, 'code' => 'COM-1', 'title' => 'Partial']);
    $byCode = WorkOrder::factory()->create(['code' => 'COM-16341', 'title' => 'By code']);
    Sanctum::actingAs($actor);

    $search = fn (string $term): array => collect($this->postJson('/api/tables/work-orders/rows', [
        'startRow' => 0, 'endRow' => 25, 'search' => $term,
    ])->assertOk()->json('items'))->pluck('id')->all();

    expect($search('16341'))->toEqualCanonicalizing([$target->id, $byCode->id]) // id OR code LIKE
        ->and($search('COM-16341'))->toBe([$byCode->id]) // a non-numeric term never reaches the id
        ->and($search('1634'))->not->toContain($partial->id);
});

it('the `type`/`status` badge columns declare their enumKey + full badges catalogue (AC-040)', function () {
    $actor = workOrderUserWith(['viewAny']);
    Sanctum::actingAs($actor);

    $columns = collect($this->getJson('/api/tables/work-orders/columns')->assertOk()->json('data.columns'))->keyBy('id');

    expect($columns['type']['enumKey'])->toBe('work_order_type')
        ->and(collect($columns['type']['badges'])->pluck('value')->all())->toEqualCanonicalizing(['processing', 'project'])
        ->and($columns['status']['enumKey'])->toBe('work_order_work_phase')
        ->and(collect($columns['status']['badges'])->pluck('value')->all())->toEqualCanonicalizing(['to_plan', 'in_progress', 'completed', 'cancelled', 'terminated'])
        ->and($columns['is_force_closed'])->not->toHaveKey('enumKey');
});

it('distinct-values for `type`/`status` returns the FULL declared set, not just values present in current rows (AC-040)', function () {
    $actor = workOrderUserWith(['viewAny']);
    WorkOrder::factory()->create(['type' => WorkOrderType::Processing, 'is_force_closed' => false]);
    Sanctum::actingAs($actor);

    $typeValues = $this->postJson('/api/tables/work-orders/values', ['columnId' => 'type', 'limit' => 25])
        ->assertOk()->json('data.values');
    expect($typeValues)->toEqualCanonicalizing(['processing', 'project']);

    $statusValues = $this->postJson('/api/tables/work-orders/values', ['columnId' => 'status', 'limit' => 25])
        ->assertOk()->json('data.values');
    expect($statusValues)->toEqualCanonicalizing(['to_plan', 'in_progress', 'completed', 'cancelled', 'terminated']);
});

it('403 without work-orders.viewAny', function () {
    $actor = workOrderUserWith([]);
    Sanctum::actingAs($actor);

    $this->getJson('/api/tables/work-orders/columns')->assertForbidden();
});

// ---------------------------------------------------------------------------
// contract_number/quote derived from quotes.code/quotes.title — AC-041
// ---------------------------------------------------------------------------

it('sorts by contract_number using quotes.code (AC-041)', function () {
    $actor = workOrderUserWith(['viewAny', 'view']);
    $quoteA = Quote::factory()->create(['code' => 'QUO-0001']);
    $quoteB = Quote::factory()->create(['code' => 'QUO-0002']);
    WorkOrder::factory()->create(['quote_id' => $quoteB->id, 'title' => 'B']);
    WorkOrder::factory()->create(['quote_id' => $quoteA->id, 'title' => 'A']);
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/tables/work-orders/rows', [
        'startRow' => 0, 'endRow' => 25,
        'sortModel' => [['colId' => 'contract_number', 'sort' => 'asc']],
    ])->assertOk();

    expect(collect($response->json('items'))->pluck('contract_number')->all())->toBe(['QUO-0001', 'QUO-0002']);
});

it('title filters by a "contains" condition, with no value checklist (user request 2026-11-26)', function () {
    $actor = workOrderUserWith(['viewAny', 'view']);
    WorkOrder::factory()->create(['title' => 'Formazione sicurezza Rossi']);
    WorkOrder::factory()->create(['title' => 'Consulenza HACCP']);
    Sanctum::actingAs($actor);

    $columns = collect($this->getJson('/api/tables/work-orders/columns')->assertOk()->json('data.columns'))->keyBy('id');
    expect($columns['title']['filterType'])->toBe('text')
        ->and($columns['title']['hasFilterValues'])->toBeFalse();

    $response = $this->postJson('/api/tables/work-orders/rows', [
        'startRow' => 0, 'endRow' => 25,
        'filterModel' => ['title' => ['filterType' => 'text', 'type' => 'contains', 'filter' => 'sicurezza']],
    ])->assertOk();

    expect(collect($response->json('items'))->pluck('title')->all())->toBe(['Formazione sicurezza Rossi']);
});

it('filters by contract_number text on quotes.code (AC-041)', function () {
    $actor = workOrderUserWith(['viewAny', 'view']);
    $matching = Quote::factory()->create(['code' => 'QUO-1234']);
    $other = Quote::factory()->create(['code' => 'QUO-9999']);
    WorkOrder::factory()->create(['quote_id' => $matching->id, 'title' => 'Matching']);
    WorkOrder::factory()->create(['quote_id' => $other->id, 'title' => 'Other']);
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/tables/work-orders/rows', [
        'startRow' => 0, 'endRow' => 25,
        'filterModel' => ['contract_number' => ['filterType' => 'text', 'type' => 'contains', 'filter' => '1234']],
    ])->assertOk();

    $titles = collect($response->json('items'))->pluck('title')->all();
    expect($titles)->toBe(['Matching']);
});

it('rows expose `quote` as quotes.title (AC-041)', function () {
    $actor = workOrderUserWith(['viewAny', 'view']);
    $quote = Quote::factory()->create(['title' => 'Offerta di riferimento']);
    WorkOrder::factory()->create(['quote_id' => $quote->id, 'title' => 'Row']);
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/tables/work-orders/rows', ['startRow' => 0, 'endRow' => 25])->assertOk();
    $row = collect($response->json('items'))->firstWhere('title', 'Row');

    expect($row['quote'])->toBe('Offerta di riferimento');
});

// ---------------------------------------------------------------------------
// contract_expiry_date derived from quote.contract.expiry_date
// ---------------------------------------------------------------------------

function workOrderWithContractExpiry(?string $expiryDate, string $title): WorkOrder
{
    $quote = Quote::factory()->create();
    Contract::factory()->create(['quote_id' => $quote->id, 'expiry_date' => $expiryDate]);

    return WorkOrder::factory()->create(['quote_id' => $quote->id, 'title' => $title]);
}

it('rows expose `contract_expiry_date` as the contract expiry date, null without a contract', function () {
    $actor = workOrderUserWith(['viewAny', 'view']);
    workOrderWithContractExpiry('2027-03-31', 'With contract');
    WorkOrder::factory()->create(['title' => 'Without contract']);
    Sanctum::actingAs($actor);

    $items = collect($this->postJson('/api/tables/work-orders/rows', ['startRow' => 0, 'endRow' => 25])->assertOk()->json('items'));

    expect(substr((string) $items->firstWhere('title', 'With contract')['contract_expiry_date'], 0, 10))->toBe('2027-03-31')
        ->and($items->firstWhere('title', 'Without contract')['contract_expiry_date'])->toBeNull();
});

it('sorts by contract_expiry_date using contracts.expiry_date', function () {
    $actor = workOrderUserWith(['viewAny', 'view']);
    workOrderWithContractExpiry('2027-06-30', 'Later');
    workOrderWithContractExpiry('2026-12-31', 'Earlier');
    Sanctum::actingAs($actor);

    $titles = fn (string $sort): array => collect($this->postJson('/api/tables/work-orders/rows', [
        'startRow' => 0, 'endRow' => 25,
        'sortModel' => [['colId' => 'contract_expiry_date', 'sort' => $sort]],
    ])->assertOk()->json('items'))->pluck('title')->all();

    expect($titles('asc'))->toBe(['Earlier', 'Later'])
        ->and($titles('desc'))->toBe(['Later', 'Earlier']);
});

it('filters by contract_expiry_date with a date range on contracts.expiry_date', function () {
    $actor = workOrderUserWith(['viewAny', 'view']);
    workOrderWithContractExpiry('2027-01-15', 'Inside');
    workOrderWithContractExpiry('2028-01-15', 'Outside');
    WorkOrder::factory()->create(['title' => 'Without contract']);
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/tables/work-orders/rows', [
        'startRow' => 0, 'endRow' => 25,
        'filterModel' => ['contract_expiry_date' => [
            'filterType' => 'date', 'type' => 'inRange', 'dateFrom' => '2027-01-01', 'dateTo' => '2027-12-31',
        ]],
    ])->assertOk();

    expect(collect($response->json('items'))->pluck('title')->all())->toBe(['Inside']);
});

it('rejects an inline edit of the read-only contract_expiry_date', function () {
    $actor = workOrderUserWith(['viewAny', 'view', 'update']);
    $workOrder = workOrderWithContractExpiry('2027-01-15', 'Read only');
    Sanctum::actingAs($actor);

    $this->patchJson("/api/tables/work-orders/rows/{$workOrder->id}", [
        'column' => 'contract_expiry_date', 'value' => '2030-01-01',
    ])->assertStatus(422);

    expect(Contract::query()->where('quote_id', $workOrder->quote_id)->value('expiry_date')?->toDateString())->toBe('2027-01-15');
});

// ---------------------------------------------------------------------------
// registry (Anagrafica) derived from quote.opportunity.registry
// ---------------------------------------------------------------------------

function workOrderForRegistry(string $registryName, string $title): WorkOrder
{
    $registry = Registry::factory()->create(['name' => $registryName]);
    $opportunity = Opportunity::factory()->create(['registry_id' => $registry->id]);
    $quote = Quote::factory()->create(['opportunity_id' => $opportunity->id]);

    return WorkOrder::factory()->create(['quote_id' => $quote->id, 'title' => $title]);
}

it('rows expose `registry` as the {id, name} of quote.opportunity.registry', function () {
    $actor = workOrderUserWith(['viewAny', 'view']);
    $workOrder = workOrderForRegistry('Acme S.p.A.', 'Row');
    Sanctum::actingAs($actor);

    $row = collect($this->postJson('/api/tables/work-orders/rows', ['startRow' => 0, 'endRow' => 25])->assertOk()->json('items'))
        ->firstWhere('title', 'Row');

    expect($row['registry'])->toBe(['id' => $workOrder->quote->opportunity->registry_id, 'name' => 'Acme S.p.A.']);
});

it('filters by registry name with a set filter', function () {
    $actor = workOrderUserWith(['viewAny', 'view']);
    workOrderForRegistry('Acme S.p.A.', 'Matching');
    workOrderForRegistry('Beta S.r.l.', 'Other');
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/tables/work-orders/rows', [
        'startRow' => 0, 'endRow' => 25,
        'filterModel' => ['registry' => ['filterType' => 'set', 'values' => ['Acme S.p.A.']]],
    ])->assertOk();

    expect(collect($response->json('items'))->pluck('title')->all())->toBe(['Matching']);
});

it('sorts by registry name', function () {
    $actor = workOrderUserWith(['viewAny', 'view']);
    workOrderForRegistry('Zeta', 'Z');
    workOrderForRegistry('Alfa', 'A');
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/tables/work-orders/rows', [
        'startRow' => 0, 'endRow' => 25,
        'sortModel' => [['colId' => 'registry', 'sort' => 'desc']],
    ])->assertOk();

    expect(collect($response->json('items'))->pluck('registry.name')->all())->toBe(['Zeta', 'Alfa']);
});

it('distinct-values for `registry` lists only the registries reached by a work order', function () {
    $actor = workOrderUserWith(['viewAny']);
    workOrderForRegistry('Beta S.r.l.', 'Second');
    workOrderForRegistry('Acme S.p.A.', 'First');
    Registry::factory()->create(['name' => 'Unrelated S.r.l.']);
    Sanctum::actingAs($actor);

    $values = $this->postJson('/api/tables/work-orders/values', ['columnId' => 'registry', 'limit' => 25])
        ->assertOk()->json('data.values');

    expect($values)->toBe(['Acme S.p.A.', 'Beta S.r.l.']);
});

it('distinct-values for `registry` follow the other active filters and the search', function () {
    $actor = workOrderUserWith(['viewAny']);
    workOrderForRegistry('Beta S.r.l.', 'Corso sicurezza');
    workOrderForRegistry('Acme S.p.A.', 'Corso sicurezza avanzato');
    workOrderForRegistry('Gamma S.n.c.', 'Consulenza');
    Sanctum::actingAs($actor);

    $titleFilter = ['title' => ['filterType' => 'text', 'type' => 'contains', 'filter' => 'sicurezza']];

    expect($this->postJson('/api/tables/work-orders/values', ['columnId' => 'registry', 'filterModel' => $titleFilter, 'limit' => 25])
        ->assertOk()->json('data.values'))->toBe(['Acme S.p.A.', 'Beta S.r.l.'])
        ->and($this->postJson('/api/tables/work-orders/values', ['columnId' => 'registry', 'filterModel' => $titleFilter, 'search' => 'bet', 'limit' => 25])
            ->assertOk()->json('data.values'))->toBe(['Beta S.r.l.'])
        ->and($this->postJson('/api/tables/work-orders/values', ['columnId' => 'registry', 'filterModel' => ['title' => ['filterType' => 'text', 'type' => 'contains', 'filter' => 'nessuna']], 'limit' => 25])
            ->assertOk()->json('data.values'))->toBe([]);
});

// ---------------------------------------------------------------------------
// status filter matches the badge exactly — AC-034
// ---------------------------------------------------------------------------

// Spec 0395 (REQUIREMENT CHANGED): the status is the persisted working phase.
it('filtering a status returns exactly the rows the Resource badges with it (AC-034)', function () {
    $actor = workOrderUserWith(['viewAny', 'view']);
    $open = WorkOrder::factory()->create(['is_force_closed' => false, 'title' => 'Open one']);
    $closed = WorkOrder::factory()->forceClosed()->create(['title' => 'Closed one']);
    $closed->forceFill(['work_phase' => 'cancelled'])->save();
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/tables/work-orders/rows', [
        'startRow' => 0, 'endRow' => 25,
        'filterModel' => ['status' => ['filterType' => 'set', 'values' => ['cancelled']]],
    ])->assertOk();

    $titles = collect($response->json('items'))->pluck('title')->all();
    expect($titles)->toBe(['Closed one']);

    $detail = $this->getJson("/api/work-orders/{$closed->id}")->json('data');
    expect($detail['status']['value'])->toBe('cancelled');

    $openDetail = $this->getJson("/api/work-orders/{$open->id}")->json('data');
    expect($openDetail['status']['value'])->toBe('to_plan');
});

// ---------------------------------------------------------------------------
// export — AC-042
// ---------------------------------------------------------------------------

it('POST /api/exports/work-orders exports the visible columns (AC-042)', function () {
    Storage::fake('local');
    $actor = workOrderUserWith(['viewAny', 'view', 'export']);
    $quote = Quote::factory()->create(['code' => 'QUO-5001']);
    WorkOrder::factory()->create(['quote_id' => $quote->id, 'code' => 'COM-5001', 'title' => 'Esportata']);
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/exports/work-orders', [
        'format' => 'csv',
        'columns' => [
            ['colId' => 'code', 'header' => 'Code'],
            ['colId' => 'title', 'header' => 'Title'],
        ],
    ])->assertCreated();

    $run = ExportRun::findOrFail($response->json('data.export_run.id'))->fresh();

    expect($run->row_count)->toBe(1);

    $csv = Storage::disk('local')->get($run->file_path);
    $lines = array_values(array_filter(explode("\n", trim($csv, "\xEF\xBB\xBF\n"))));
    $rows = array_map(static fn (string $line): array => str_getcsv($line, ',', '"', ''), $lines);

    expect($rows[0])->toBe(['Code', 'Title'])
        ->and($rows[1])->toBe(['COM-5001', 'Esportata']);
});

// ---------------------------------------------------------------------------
// bulk-delete — AC-043
// ---------------------------------------------------------------------------

it('bulk-delete goes through the same delete path: pivot rows cascade too (AC-043)', function () {
    $actor = workOrderUserWith(['viewAny', 'delete']);
    $workOrder = WorkOrder::factory()->create();
    $line = QuoteLine::factory()->create(['quote_id' => $workOrder->quote_id]);
    $workOrder->quoteLines()->attach($line->id);
    Sanctum::actingAs($actor);

    $this->postJson('/api/tables/work-orders/bulk-delete', ['ids' => [$workOrder->id]])->assertOk();

    $this->assertDatabaseMissing('work_orders', ['id' => $workOrder->id]);
    $this->assertDatabaseMissing('quote_line_work_order', ['work_order_id' => $workOrder->id]);
});
