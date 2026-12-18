<?php

use App\Enums\ContactTypeEnum;
use App\Models\Opportunity;
use App\Models\PersonalData;
use App\Models\ProformaRequest;
use App\Models\PurchaseRequest;
use App\Models\Quote;
use App\Models\QuoteWorkflowStatus;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\Role;
use App\Models\Task;
use App\Models\TaskStatus;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderWorkflowStatus;
use App\Services\ProformaRequests\ProformaRequestNotable;
use App\Services\PurchaseRequests\PurchaseRequestNotable;
use App\Services\Tasks\TaskNotable;
use App\Services\WorkOrders\WorkOrderNotable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

/*
|--------------------------------------------------------------------------
| Notes dialog record card (spec 0466)
|--------------------------------------------------------------------------
|
| GET /api/notes/subject: the facts of the record a notes dialog is open on,
| behind the notes read gate. The hosts whose read gate needs a membership
| scope (task, commessa) are described directly through their descriptor; the
| endpoint itself is exercised on the permission-gated hosts and on the
| Opportunita' (super-admin reaches it).
*/

uses(RefreshDatabase::class);

beforeEach(fn () => Model::preventLazyLoading());
afterEach(fn () => Model::preventLazyLoading(false));

if (! function_exists('subjectActor')) {
    /**
     * @param  array<int, string>  $permissions
     */
    function subjectActor(array $permissions): User
    {
        foreach (['registries.view', 'referents.view'] as $permission) {
            Permission::findOrCreate($permission);
        }

        return tap(User::factory()->create())->givePermissionTo($permissions);
    }

    function subjectSuperAdmin(): User
    {
        Role::query()->firstOrCreate(['name' => 'super-admin']);

        return tap(User::factory()->create())->assignRole('super-admin');
    }

    /**
     * A referent with a card holding a non-primary and a primary phone, and one email.
     */
    function subjectReferent(string $name = 'Mario Rossi'): Referent
    {
        $referent = Referent::factory()->withPersonalData()->create();
        $referent->forceFill(['name' => $name])->save();
        subjectContacts($referent->personalData()->firstOrFail(), '+39 011 000', '+39 333 111', 'mario@example.test');

        return $referent;
    }

    function subjectContacts(PersonalData $card, string $otherPhone, string $primaryPhone, string $email): void
    {
        $card->contacts()->create(['type' => ContactTypeEnum::Phone->value, 'value' => $otherPhone, 'is_primary' => false]);
        $card->contacts()->create(['type' => ContactTypeEnum::Phone->value, 'value' => $primaryPhone, 'is_primary' => true]);
        $card->contacts()->create(['type' => ContactTypeEnum::Email->value, 'value' => $email, 'is_primary' => false]);
    }

    /**
     * @return array<string, string>
     */
    function subjectFields(array $subject): array
    {
        return collect($subject['fields'])->pluck('value', 'key')->all();
    }
}

it('AC-001 an anagrafica: VAT number, own primary contacts and primary referent', function () {
    $registry = Registry::factory()->withPersonalData(fn ($card) => $card->state(['vat_number' => '01234567890']))->create();
    subjectContacts($registry->personalData()->firstOrFail(), '+39 02 000', '+39 02 111', 'info@acme.test');
    $registry->forceFill(['name' => 'ACME srl', 'primary_referent_id' => subjectReferent()->id])->save();

    Sanctum::actingAs(subjectActor(['registries.view', 'referents.view']));

    $response = $this->getJson("/api/notes/subject?entity_type=registries&entity_id={$registry->id}")->assertOk();

    expect($response->json('data.title'))->toBe('ACME srl')
        ->and(subjectFields($response->json('data')))->toBe([
            'vat_number' => '01234567890',
            'phone' => '+39 02 111',
            'email' => 'info@acme.test',
            'referent' => 'Mario Rossi',
            'referent_phone' => '+39 333 111',
            'referent_email' => 'mario@example.test',
        ]);
});

it('AC-003 without referents.view the referent is named but its contacts stay out', function () {
    $registry = Registry::factory()->create(['primary_referent_id' => subjectReferent()->id]);

    Sanctum::actingAs(subjectActor(['registries.view']));

    $fields = subjectFields($this->getJson("/api/notes/subject?entity_type=registries&entity_id={$registry->id}")->assertOk()->json('data'));

    expect($fields)->toHaveKey('referent', 'Mario Rossi')
        ->not->toHaveKey('referent_phone')
        ->not->toHaveKey('referent_email');
});

it('AC-001 a referent: own contacts and its first three anagrafiche by name', function () {
    $referent = subjectReferent();
    $referent->registries()->attach(collect(['Delta', 'Alfa', 'Gamma', 'Beta'])
        ->map(fn (string $name) => Registry::factory()->create(['name' => $name])->id));

    Sanctum::actingAs(subjectActor(['referents.view']));

    $response = $this->getJson("/api/notes/subject?entity_type=referents&entity_id={$referent->id}")->assertOk();

    expect($response->json('data.title'))->toBe('Mario Rossi')
        ->and(subjectFields($response->json('data')))->toBe([
            'phone' => '+39 333 111',
            'email' => 'mario@example.test',
            'registries' => 'Alfa, Beta, Delta',
        ]);
});

it('AC-002 refuses who cannot read the notes, a missing record and an unknown slug', function () {
    $registry = Registry::factory()->create();
    Sanctum::actingAs(subjectActor([]));

    $this->getJson("/api/notes/subject?entity_type=registries&entity_id={$registry->id}")->assertForbidden();
    $this->getJson('/api/notes/subject?entity_type=registries&entity_id=999999')->assertNotFound();
    $this->getJson("/api/notes/subject?entity_type=unknown&entity_id={$registry->id}")->assertUnprocessable();
    $this->getJson('/api/notes/subject?entity_type=registries')->assertUnprocessable();
});

it('AC-001 an opportunita locked on one offer names the offer and its status', function () {
    $referent = subjectReferent();
    $opportunity = Opportunity::factory()->create(['name' => 'Formazione 2027', 'referent_id' => $referent->id]);
    $opportunity->registry->forceFill(['name' => 'ACME srl'])->save();
    $status = QuoteWorkflowStatus::factory()->create(['name' => 'In trattativa', 'color' => 'amber']);
    $quote = Quote::factory()->for($opportunity)->create(['title' => 'Corso sicurezza']);
    $quote->forceFill(['quote_workflow_status_id' => $status->id])->save();

    Sanctum::actingAs(subjectSuperAdmin());

    $general = $this->getJson("/api/notes/subject?entity_type=request-management&entity_id={$opportunity->id}")->assertOk();
    $locked = $this->getJson("/api/notes/subject?entity_type=request-management&entity_id={$opportunity->id}&quote_id={$quote->id}")->assertOk();

    expect($general->json('data.title'))->toBe('Formazione 2027')
        ->and(subjectFields($general->json('data')))->toBe([
            'registry' => 'ACME srl',
            'referent' => 'Mario Rossi',
            'referent_phone' => '+39 333 111',
            'referent_email' => 'mario@example.test',
        ])
        ->and(subjectFields($locked->json('data')))->toMatchArray([
            'quote' => "{$quote->code} — Corso sicurezza",
            'quote_status' => 'In trattativa',
            'registry' => 'ACME srl',
        ])
        ->and(collect($locked->json('data.fields'))->firstWhere('key', 'quote_status'))->toBe(['key' => 'quote_status', 'value' => 'In trattativa', 'color' => 'amber'])
        ->and(collect($general->json('data.fields'))->pluck('color')->filter()->all())->toBe([]);
});

it('AC-002 a quote_id of another opportunita is a 422', function () {
    $opportunity = Opportunity::factory()->create();
    $foreignQuote = Quote::factory()->create();

    Sanctum::actingAs(subjectSuperAdmin());

    $this->getJson("/api/notes/subject?entity_type=request-management&entity_id={$opportunity->id}&quote_id={$foreignQuote->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('quote_id');
});

it('AC-001 a task: status, due date, links, and the opportunita anagrafica and referent when it has none (D-6)', function () {
    $opportunity = Opportunity::factory()->create(['name' => 'Formazione 2027', 'referent_id' => subjectReferent()->id]);
    $opportunity->registry->forceFill(['name' => 'ACME srl'])->save();
    $task = Task::factory()->create([
        'title' => 'Richiamare il cliente',
        'task_status_id' => TaskStatus::factory()->create(['name' => 'Da fare', 'color' => 'blue'])->id,
        'end_date' => '2027-01-15',
        'opportunity_id' => $opportunity->id,
    ]);

    $subject = app(TaskNotable::class)->subject(Task::query()->findOrFail($task->id), subjectSuperAdmin(), null)->toArray();

    expect($subject['title'])->toBe('Richiamare il cliente')
        ->and(subjectFields($subject))->toBe([
            'status' => 'Da fare',
            'due_date' => '2027-01-15',
            'opportunity' => 'Formazione 2027',
            'registry' => 'ACME srl',
            'referent' => 'Mario Rossi',
            'referent_phone' => '+39 333 111',
            'referent_email' => 'mario@example.test',
        ])
        ->and($subject['fields'][0])->toBe(['key' => 'status', 'value' => 'Da fare', 'color' => 'blue']);
});

it('AC-001 a commessa: status, offer, anagrafica and the referent of its opportunita', function () {
    $opportunity = Opportunity::factory()->create(['referent_id' => subjectReferent()->id]);
    $quote = Quote::factory()->for($opportunity)->create(['title' => 'Corso sicurezza']);
    $registry = Registry::factory()->create(['name' => 'ACME srl']);
    $workOrder = WorkOrder::factory()->create(['quote_id' => $quote->id, 'registry_id' => $registry->id, 'title' => 'Sicurezza 2027']);
    $workOrder->forceFill(['work_order_workflow_status_id' => WorkOrderWorkflowStatus::factory()->create(['name' => 'In corso', 'color' => 'green'])->id])->save();

    $subject = app(WorkOrderNotable::class)->subject(WorkOrder::query()->findOrFail($workOrder->id), subjectActor([]), null)->toArray();

    expect($subject['title'])->toBe("{$workOrder->code} — Sicurezza 2027")
        ->and(subjectFields($subject))->toBe([
            'status' => 'In corso',
            'quote' => "{$quote->code} — Corso sicurezza",
            'registry' => 'ACME srl',
            'referent' => 'Mario Rossi',
        ])
        ->and($subject['fields'][0])->toBe(['key' => 'status', 'value' => 'In corso', 'color' => 'green']);
});

it('AC-001 a proforma request and an RDA name their commessa, offer and parties', function () {
    $registry = Registry::factory()->create(['name' => 'ACME srl']);
    $workOrder = WorkOrder::factory()->create(['registry_id' => $registry->id, 'title' => 'Sicurezza 2027']);
    $proforma = ProformaRequest::factory()->create([
        'work_order_id' => $workOrder->id,
        'quote_id' => $workOrder->quote_id,
        'supplier_id' => Registry::factory()->create(['name' => 'Docenti srl'])->id,
    ]);
    $purchaseRequest = PurchaseRequest::factory()->create(['customer_id' => $registry->id, 'work_order_id' => $workOrder->id]);
    $viewer = subjectActor([]);

    $proformaSubject = app(ProformaRequestNotable::class)->subject(ProformaRequest::query()->findOrFail($proforma->id), $viewer, null)->toArray();
    $rdaSubject = app(PurchaseRequestNotable::class)->subject(PurchaseRequest::query()->findOrFail($purchaseRequest->id), $viewer, null)->toArray();
    $quote = Quote::query()->findOrFail($workOrder->quote_id);

    expect(subjectFields($proformaSubject))->toBe([
        'quote' => "{$quote->code} — {$quote->title}",
        'registry' => 'ACME srl',
        'supplier' => 'Docenti srl',
    ])->and(subjectFields($rdaSubject))->toBe([
        'customer' => 'ACME srl',
        'work_order' => "{$workOrder->code} — Sicurezza 2027",
    ]);
});
