<?php

use App\Models\FinancialAccount;
use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Models\ProformaRequest;
use App\Models\Registry;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function invoicesTableUserWith(array $abilities): User
{
    foreach (['viewAny', 'view', 'create', 'update', 'delete', 'export', 'viewActivity', 'collect'] as $ability) {
        Permission::findOrCreate("invoices.{$ability}");
    }

    $user = User::factory()->create();

    foreach ($abilities as $ability) {
        $user->givePermissionTo("invoices.{$ability}");
    }

    return $user;
}

function invoiceOn(string $date, array $attributes = []): Invoice
{
    return Invoice::factory()->create($attributes + ['document_date' => $date, 'year' => (int) substr($date, 0, 4)]);
}

function invoiceRows(array $body = []): array
{
    return test()->postJson('/api/tables/invoices/rows', $body + ['startRow' => 0, 'endRow' => 50])->assertOk()->json();
}

it('AC-007: exposes the contract columns, the year/month filter columns and the action catalogue', function () {
    Sanctum::actingAs(invoicesTableUserWith(['viewAny', 'view', 'update', 'delete', 'viewActivity']));

    $data = $this->getJson('/api/tables/invoices/columns')->assertOk()->json('data');
    $columns = collect($data['columns'])->keyBy('id');

    expect($columns->keys()->all())->toBe([
        'id', 'number_label', 'number', 'document_date', 'type', 'external_number', 'external_date', 'customer',
        'company', 'payment_method', 'financial_account', 'work_order_code', 'quote_code', 'net_amount', 'vat_amount', 'total_amount',
        'collected_amount', 'residual_amount', 'payment_status', 'last_reminder_at', 'tag', 'deviation', 'document_year', 'document_month',
    ])
        ->and($columns['document_month']['filterType'])->toBe('set')
        ->and($columns['document_year']['filterable'])->toBeTrue()
        ->and($columns['document_year']['visible'])->toBeFalse()
        // Spec 0261 (REQUIREMENT CHANGED): edit and details live on the record, opened by `view`.
        ->and(collect($data['actions'])->pluck('key')->all())->toBe(['view', 'delete', 'activity', 'pdf'])
        ->and($data['defaultSort'])->toBe([
            ['columnId' => 'document_date', 'direction' => 'desc'],
            ['columnId' => 'number', 'direction' => 'desc'],
        ]);
});

it('AC-007: rows carry the contract fields, the collected/residual amounts and the payment status', function () {
    Sanctum::actingAs(invoicesTableUserWith(['viewAny', 'view', 'update', 'delete', 'viewActivity']));
    $paid = invoiceOn('2026-01-10', ['number' => 1, 'net_amount' => '100.00', 'vat_amount' => '22.00', 'total_amount' => '122.00']);
    InvoiceInstallment::factory()->create(['invoice_id' => $paid->id, 'amount' => '122.00', 'collected_amount' => '122.00', 'collected_at' => '2026-02-01']);
    $notDue = invoiceOn('2026-01-11', ['number' => 2]);
    InvoiceInstallment::factory()->create(['invoice_id' => $notDue->id, 'due_date' => Carbon::today()->addDays(5)->toDateString()]);
    $overdue = invoiceOn('2026-01-12', ['number' => 3]);
    InvoiceInstallment::factory()->create(['invoice_id' => $overdue->id, 'due_date' => Carbon::today()->subDays(5)->toDateString()]);
    $serious = invoiceOn('2026-01-13', ['number' => 4]);
    InvoiceInstallment::factory()->create(['invoice_id' => $serious->id, 'sequence' => 1, 'amount' => '10.00', 'collected_amount' => '10.00', 'collected_at' => '2026-02-01']);
    InvoiceInstallment::factory()->create(['invoice_id' => $serious->id, 'sequence' => 2, 'due_date' => Carbon::today()->subDays(22)->toDateString()]);

    $rows = collect(invoiceRows()['items'])->keyBy('id');

    expect($rows[$paid->id])->toMatchArray([
        'number_label' => '1/2026', 'type' => 'proforma', 'collected_amount' => '122.00',
        'residual_amount' => '0.00', 'payment_status' => 'paid', 'total_amount' => '122.00',
    ])
        ->and(array_keys($rows[$paid->id]))->toContain(
            'number', 'document_date', 'external_number', 'external_date', 'customer', 'company', 'payment_method', 'financial_account',
            'work_order_code', 'quote_code', 'net_amount', 'vat_amount', 'tag', 'deviation', 'actions',
        )
        ->and($rows[$paid->id]['actions'])->toBe(['view', 'delete', 'activity', 'pdf'])
        ->and($rows[$notDue->id]['payment_status'])->toBe('not_due')
        ->and($rows[$overdue->id]['payment_status'])->toBe('overdue')
        ->and($rows[$serious->id]['payment_status'])->toBe('seriously_overdue')
        ->and($rows[$serious->id]['collected_amount'])->toBe('10.00');
});

it('spec 0361: a written-off installment closes the invoice: residual 0, status paid, footer residual net of the write-off', function () {
    Sanctum::actingAs(invoicesTableUserWith(['viewAny']));
    $roundedOff = invoiceOn('2026-01-10', ['number' => 1, 'total_amount' => '1000.00']);
    InvoiceInstallment::factory()->create([
        'invoice_id' => $roundedOff->id, 'amount' => '1000.00', 'collected_amount' => '999.80', 'collected_at' => '2026-02-01',
        'due_date' => Carbon::today()->subDays(30)->toDateString(), 'write_off_amount' => '0.20', 'write_off_reason' => 'rounding',
    ]);
    $badDebt = invoiceOn('2026-01-11', ['number' => 2, 'total_amount' => '50.00']);
    InvoiceInstallment::factory()->create([
        'invoice_id' => $badDebt->id, 'amount' => '50.00', 'collected_amount' => '0.00', 'collected_at' => '2026-02-01',
        'due_date' => Carbon::today()->subDays(30)->toDateString(), 'write_off_amount' => '50.00', 'write_off_reason' => 'bad_debt',
    ]);

    $response = invoiceRows();
    $rows = collect($response['items'])->keyBy('id');

    expect($rows[$roundedOff->id])->toMatchArray(['collected_amount' => '999.80', 'residual_amount' => '0.00', 'payment_status' => 'paid'])
        ->and($rows[$badDebt->id])->toMatchArray(['collected_amount' => '0.00', 'residual_amount' => '0.00', 'payment_status' => 'paid'])
        ->and($response['meta']['aggregates']['residual_amount'])->toBe('0.00');
});

it('AC-007: document_month=[1,3] with document_year narrows, and aggregates equal the sum of the filtered rows', function () {
    Sanctum::actingAs(invoicesTableUserWith(['viewAny']));
    $jan = invoiceOn('2026-01-15', ['net_amount' => '100.00', 'vat_amount' => '22.00', 'total_amount' => '122.00']);
    $mar = invoiceOn('2026-03-02', ['net_amount' => '200.50', 'vat_amount' => '44.11', 'total_amount' => '244.61']);
    invoiceOn('2026-02-10');
    invoiceOn('2025-03-10');
    InvoiceInstallment::factory()->create(['invoice_id' => $jan->id, 'sequence' => 1, 'amount' => '60.00', 'collected_amount' => '60.00', 'collected_at' => '2026-02-01']);
    InvoiceInstallment::factory()->create(['invoice_id' => $mar->id, 'sequence' => 1, 'amount' => '244.61', 'collected_amount' => '100.00', 'collected_at' => '2026-03-20']);

    $result = invoiceRows(['filterModel' => [
        'document_month' => ['filterType' => 'set', 'values' => ['1', '3', '99', 'x']],
        'document_year' => ['filterType' => 'set', 'values' => ['2026']],
    ]]);

    expect(collect($result['items'])->pluck('id')->all())->toBe([$mar->id, $jan->id])
        ->and($result['meta']['aggregates'])->toBe([
            'net_amount' => '300.50',
            'vat_amount' => '66.11',
            'total_amount' => '366.61',
            'collected_amount' => '160.00',
            'residual_amount' => '206.61',
        ]);
});

it('AC-007: type, company, customer and number_label filters and the customer sort', function () {
    Sanctum::actingAs(invoicesTableUserWith(['viewAny']));
    $proforma = invoiceOn('2026-01-10', ['number' => 7, 'year' => 2026]);
    $invoice = Invoice::factory()->asInvoice()->create(['document_date' => '2026-02-10', 'year' => 2026, 'number' => 8]);

    $ids = fn (array $body) => collect(invoiceRows($body)['items'])->pluck('id')->all();

    expect($ids(['filterModel' => ['type' => ['filterType' => 'set', 'values' => ['invoice']]]]))->toBe([$invoice->id])
        ->and($ids(['filterModel' => ['company' => ['filterType' => 'set', 'values' => [$proforma->company->denomination]]]]))->toBe([$proforma->id])
        ->and($ids(['filterModel' => ['customer' => ['filterType' => 'text', 'type' => 'contains', 'filter' => $invoice->customer->name]]]))->toBe([$invoice->id])
        ->and($ids(['filterModel' => ['number_label' => ['filterType' => 'text', 'filter' => '7/2026']]]))->toBe([$proforma->id])
        ->and($ids(['filterModel' => ['number_label' => ['filterType' => 'text', 'filter' => 'abc']]]))->toBe([])
        ->and($ids(['sortModel' => [['colId' => 'customer', 'sort' => 'asc']]]))->toHaveCount(2)
        ->and($ids([]))->toBe([$invoice->id, $proforma->id]);
});

it('lists the type set-filter values as enum codes, so the type tabs keep their filter', function () {
    Sanctum::actingAs(invoicesTableUserWith(['viewAny']));
    invoiceOn('2026-01-10', ['number' => 7]);
    invoiceOn('2026-01-11', ['number' => 9]);
    Invoice::factory()->asInvoice()->create(['document_date' => '2026-02-10', 'year' => 2026, 'number' => 8]);

    $this->postJson('/api/tables/invoices/values', ['columnId' => 'type', 'filterModel' => []])
        ->assertOk()
        ->assertJsonPath('data.values', ['invoice', 'proforma']);
});

it('offers only the typed condition filter on the derived text/date columns, which have no value list', function () {
    Sanctum::actingAs(invoicesTableUserWith(['viewAny']));

    $columns = collect($this->getJson('/api/tables/invoices/columns')->assertOk()->json('data.columns'))->keyBy('id');

    foreach (['number_label', 'customer', 'last_reminder_at'] as $columnId) {
        expect($columns[$columnId]['hasFilterValues'] ?? null)->toBeFalse();
        $this->postJson('/api/tables/invoices/values', ['columnId' => $columnId, 'filterModel' => []])
            ->assertOk()
            ->assertJsonPath('data.values', []);
    }
});

it('AC-007: the table is forbidden without invoices.viewAny', function () {
    Sanctum::actingAs(invoicesTableUserWith(['view']));

    $this->postJson('/api/tables/invoices/rows', ['startRow' => 0, 'endRow' => 25])->assertForbidden();
});

it('AC-007: proforma-requests rows expose invoice_id and the invoice action only with invoices.create', function () {
    $request = ProformaRequest::factory()->issued()->create();
    $open = ProformaRequest::factory()->create();
    $document = Invoice::factory()->create(['proforma_request_id' => $request->id]);
    $rows = fn () => collect(test()->postJson('/api/tables/proforma-requests/rows', ['startRow' => 0, 'endRow' => 25])->assertOk()->json('items'))->keyBy('id');
    $actionKeys = fn () => collect(test()->getJson('/api/tables/proforma-requests/columns')->assertOk()->json('data.actions'))->pluck('key');

    $creator = proformaUserWith(['viewAny', 'view']);
    $creator->givePermissionTo(Permission::findOrCreate('invoices.create'));
    $plain = proformaUserWith(['viewAny', 'view']);
    Sanctum::actingAs($creator);

    expect($rows()[$request->id]['invoice_id'])->toBe($document->id)
        ->and($rows()[$open->id]['invoice_id'])->toBeNull()
        ->and($rows()[$open->id]['actions'])->toContain('invoice')
        ->and($actionKeys())->toContain('invoice')
        ->and(collect($this->getJson('/api/tables/proforma-requests/columns')->json('data.actions'))->firstWhere('key', 'invoice')['icon'])->toBe('file-plus-2');

    Sanctum::actingAs($plain);

    expect($rows()[$open->id]['actions'])->not->toContain('invoice')
        ->and($actionKeys())->not->toContain('invoice');
});

it('filters the number column on the "number/year" label with every text operator', function () {
    Sanctum::actingAs(invoicesTableUserWith(['viewAny']));
    $twelve = invoiceOn('2026-01-10', ['number' => 12, 'year' => 2026]);
    $hundredTwelve = invoiceOn('2026-01-11', ['number' => 112, 'year' => 2026]);
    $seven = invoiceOn('2025-12-10', ['number' => 7, 'year' => 2025]);
    $ids = fn (string $type, string $term) => collect(invoiceRows(['filterModel' => ['number_label' => ['filterType' => 'text', 'type' => $type, 'filter' => $term]]])['items'])->pluck('id')->all();

    expect($ids('contains', '12/'))->toEqualCanonicalizing([$twelve->id, $hundredTwelve->id])
        ->and($ids('equals', '12/2026'))->toBe([$twelve->id])
        ->and($ids('startsWith', '1'))->toEqualCanonicalizing([$twelve->id, $hundredTwelve->id])
        ->and($ids('endsWith', '/2025'))->toBe([$seven->id])
        ->and($ids('notContains', '2026'))->toBe([$seven->id]);
});

it('filters the customer column with every text operator', function () {
    Sanctum::actingAs(invoicesTableUserWith(['viewAny']));
    $acme = invoiceOn('2026-01-10', ['number' => 1, 'customer_registry_id' => Registry::factory()->create(['name' => 'Acme Spa'])->id]);
    $beta = invoiceOn('2026-01-11', ['number' => 2, 'customer_registry_id' => Registry::factory()->create(['name' => 'Beta Acme'])->id]);
    $ids = fn (string $type, string $term) => collect(invoiceRows(['filterModel' => ['customer' => ['filterType' => 'text', 'type' => $type, 'filter' => $term]]])['items'])->pluck('id')->all();

    expect($ids('contains', 'Acme'))->toEqualCanonicalizing([$acme->id, $beta->id])
        ->and($ids('startsWith', 'Acme'))->toBe([$acme->id])
        ->and($ids('endsWith', 'Acme'))->toBe([$beta->id])
        ->and($ids('notContains', 'Spa'))->toBe([$beta->id])
        ->and($ids('equals', 'Beta Acme'))->toBe([$beta->id]);
});

it('filters the payment status in SQL with the same thresholds the cell shows', function () {
    Sanctum::actingAs(invoicesTableUserWith(['viewAny']));
    $paid = invoiceOn('2026-01-10', ['number' => 1]);
    InvoiceInstallment::factory()->create(['invoice_id' => $paid->id, 'amount' => '10.00', 'collected_amount' => '10.00', 'collected_at' => '2026-02-01']);
    $ids = [];
    foreach (['not_due' => 0, 'overdue' => 21, 'seriously_overdue' => 22] as $status => $daysLate) {
        $ids[$status] = invoiceOn('2026-01-11', ['number' => $daysLate + 2])->id;
        InvoiceInstallment::factory()->create(['invoice_id' => $ids[$status], 'due_date' => Carbon::today()->subDays($daysLate)->toDateString()]);
    }

    $filtered = fn (array $values) => collect(invoiceRows(['filterModel' => ['payment_status' => ['filterType' => 'set', 'values' => $values]]])['items'])->pluck('id')->sort()->values()->all();

    expect($filtered(['paid']))->toBe([$paid->id])
        ->and($filtered(['not_due']))->toBe([$ids['not_due']])
        ->and($filtered(['overdue']))->toBe([$ids['overdue']])
        ->and($filtered(['seriously_overdue', 'bogus']))->toBe([$ids['seriously_overdue']])
        ->and($filtered(['paid', 'not_due']))->toBe([$paid->id, $ids['not_due']]);

    $this->postJson('/api/tables/invoices/values', ['columnId' => 'payment_status', 'filterModel' => []])
        ->assertOk()->assertJsonPath('data.values', ['paid', 'not_due', 'overdue', 'seriously_overdue']);
});

it('filters the amounts, the collected and residual sums, the external date and the work order and quote codes', function () {
    Sanctum::actingAs(invoicesTableUserWith(['viewAny']));
    $small = invoiceOn('2026-01-10', ['number' => 1, 'net_amount' => '100.00', 'total_amount' => '122.00', 'external_date' => '2026-01-05', 'deviation' => '1.50', 'work_order_id' => WorkOrder::factory()]);
    InvoiceInstallment::factory()->create(['invoice_id' => $small->id, 'amount' => '122.00', 'collected_amount' => '122.00', 'collected_at' => '2026-02-01']);
    $large = invoiceOn('2026-01-11', ['number' => 2, 'net_amount' => '1000.00', 'total_amount' => '1220.00', 'external_date' => '2026-03-05']);
    InvoiceInstallment::factory()->create(['invoice_id' => $large->id, 'amount' => '1220.00', 'collected_amount' => '200.00', 'collected_at' => '2026-02-01']);

    $ids = fn (array $filterModel) => collect(invoiceRows(['filterModel' => $filterModel])['items'])->pluck('id')->all();
    $number = fn (string $type, float $value) => ['filterType' => 'number', 'type' => $type, 'filter' => $value];

    expect($ids(['net_amount' => $number('greaterThan', 500)]))->toBe([$large->id])
        ->and($ids(['total_amount' => ['filterType' => 'number', 'type' => 'inRange', 'filter' => 100, 'filterTo' => 200]]))->toBe([$small->id])
        ->and($ids(['collected_amount' => $number('equals', 200)]))->toBe([$large->id])
        ->and($ids(['residual_amount' => $number('equals', 0)]))->toBe([$small->id])
        ->and($ids(['residual_amount' => $number('greaterThanOrEqual', 1020)]))->toBe([$large->id])
        ->and($ids(['deviation' => $number('equals', 1.5)]))->toBe([$small->id])
        ->and($ids(['external_date' => ['filterType' => 'date', 'type' => 'greaterThan', 'dateFrom' => '2026-02-01']]))->toBe([$large->id])
        ->and($ids(['work_order_code' => ['filterType' => 'text', 'type' => 'contains', 'filter' => $small->workOrder->code]]))->toBe([$small->id])
        ->and($ids(['quote_code' => ['filterType' => 'text', 'type' => 'equals', 'filter' => 'NOPE']]))->toBe([]);
});

it('shows the bank of the invoice and filters it by name, listing only the banks in use', function () {
    Sanctum::actingAs(invoicesTableUserWith(['viewAny']));
    $bank = FinancialAccount::factory()->create(['name' => 'Banca Sella']);
    FinancialAccount::factory()->create(['name' => 'Banca Inutilizzata']);
    $withBank = invoiceOn('2026-01-10', ['number' => 1, 'financial_account_id' => $bank->id]);
    $withoutBank = invoiceOn('2026-01-11', ['number' => 2]);

    $rows = collect(invoiceRows()['items'])->keyBy('id');
    $filtered = invoiceRows(['filterModel' => ['financial_account' => ['filterType' => 'set', 'values' => ['Banca Sella']]]]);

    expect($rows[$withBank->id]['financial_account'])->toBe('Banca Sella')
        ->and($rows[$withoutBank->id]['financial_account'])->toBeNull()
        ->and(collect($filtered['items'])->pluck('id')->all())->toBe([$withBank->id]);

    $this->postJson('/api/tables/invoices/values', ['columnId' => 'financial_account', 'filterModel' => []])
        ->assertOk()->assertJsonPath('data.values', ['Banca Sella']);
});
