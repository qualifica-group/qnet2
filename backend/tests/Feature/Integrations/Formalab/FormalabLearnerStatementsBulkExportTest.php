<?php

use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/*
| Spec 0460: the "Prospetto contabilita' discenti" of the commesse selected in the Commesse grid,
| the legacy ProspettoContabileDiscentiExportJob workbook.
*/

const LSB_BASE = '/api/integrations/formalab/work-orders/learner-statements';

const LSB_HEADERS = ['Commessa', 'Titolo', 'Classe Formalab', 'Foglio', 'Esito'];

/** Editions Formalab knows: two with learners, one without. 903 is not in Formalab. */
const LSB_WITH_LEARNERS = [901, 902];

const LSB_EMPTY = 904;

const LSB_MISSING = 903;

/** Formalab on, with the classes above; returns the fake catalogue to change what Formalab answers. */
function lsbSetup(): ArrayObject
{
    formalabEnable();
    $learner = static fn (int $index): array => [
        'id' => $index, 'name' => 'Nome'.$index, 'last_name' => 'Cognome'.$index, 'fiscalcode' => sprintf('TSTBLK00A01H5%02dX', $index),
        'ore_presenza' => 100, 'minuti_presenza' => 0, 'ore_assenza' => 0, 'minuti_assenza' => 0, 'corso_superato' => true,
    ];
    $classes = array_map(
        static fn (int $edition): array => formalabClassPayload($edition, ['codice' => "ED_{$edition}_CORSO", 'discenti' => [$learner(1), $learner(2)]]),
        LSB_WITH_LEARNERS,
    );
    $catalog = formalabFakeApi([...$classes, formalabClassPayload(LSB_EMPTY)]);
    formalabSync();

    return $catalog;
}

function lsbActor(array $abilities = ['view', 'export', 'viewCosts']): User
{
    Permission::findOrCreate('work-orders.viewCosts');
    $user = workOrderUserWith($abilities);
    Sanctum::actingAs($user);

    return $user;
}

/**
 * @param  array<string, mixed>  $values
 */
function lsbWorkOrder(string $code, array $values = [], bool $linkCategory = true): WorkOrder
{
    $workOrder = formalabGolWorkOrder($values, $linkCategory);
    $workOrder->forceFill(['code' => $code, 'title' => 'Titolo '.$code])->saveQuietly();

    return $workOrder;
}

/**
 * @param  list<int>  $ids
 */
function lsbPost(string $action, array $ids): TestResponse
{
    return test()->postJson(LSB_BASE.'/'.$action, ['ids' => $ids], ['Accept-Language' => 'it']);
}

function lsbBook(TestResponse $response): Spreadsheet
{
    return IOFactory::load($response->baseResponse->getFile()->getPathname());
}

it('writes the Riepilogo and one sheet per commessa, the same as the single prospetto (AC-001, AC-002)', function (): void {
    lsbSetup();
    $first = lsbWorkOrder('COM-0002', ['gol_corso' => 901]);
    $second = lsbWorkOrder('COM-0001', ['gol_corso' => 902]);
    $notTraining = lsbWorkOrder('COM-0003', ['gol_corso' => 901], linkCategory: false);
    $noClass = lsbWorkOrder('COM-0004');
    $unavailable = lsbWorkOrder('COM-0005', ['gol_corso' => LSB_MISSING]);
    $noLearners = lsbWorkOrder('COM-0006', ['gol_corso' => LSB_EMPTY]);
    lsbActor();

    $ids = [$first->id, $second->id, $notTraining->id, $noClass->id, $unavailable->id, $noLearners->id];
    $response = lsbPost('export', $ids)->assertOk();
    $book = lsbBook($response);

    expect($response->headers->get('content-disposition'))->toContain('prospetto_contabile_discenti_')
        ->and($book->getSheetNames())->toBe(['Riepilogo', 'COM-0001 ED_902_CORSO', 'COM-0002 ED_901_CORSO'])
        ->and($book->getSheet(0)->toArray())->toBe([
            LSB_HEADERS,
            ['COM-0001', 'Titolo COM-0001', '902', 'COM-0001 ED_902_CORSO', 'OK'],
            ['COM-0002', 'Titolo COM-0002', '901', 'COM-0002 ED_901_CORSO', 'OK'],
            ['COM-0003', 'Titolo COM-0003', null, null, 'Commessa non di formazione: saltata'],
            ['COM-0004', 'Titolo COM-0004', null, null, 'Nessuna classe Formalab collegata: saltata'],
            ['COM-0005', 'Titolo COM-0005', (string) LSB_MISSING, null, 'Classe non disponibile in Formalab: saltata'],
            ['COM-0006', 'Titolo COM-0006', (string) LSB_EMPTY, null, 'Nessun discente in Formalab: saltata'],
        ]);

    $single = lsbBook($this->get('/api/integrations/formalab/work-orders/'.$first->id.'/learner-statement/export')->assertOk());
    expect($book->getSheetByName('COM-0002 ED_901_CORSO')->toArray())->toBe($single->getActiveSheet()->toArray())
        ->and($book->getSheet(1)->getCell('A1')->getValue())->toBe('PROSPETTO CONTABILITÀ DISCENTI');
});

it('lists only the selected commesse with a prospetto as eligible (AC-004)', function (): void {
    lsbSetup();
    $eligible = lsbWorkOrder('COM-0001', ['gol_corso' => 901]);
    $noClass = lsbWorkOrder('COM-0002');
    $notTraining = lsbWorkOrder('COM-0003', ['gol_corso' => 901], linkCategory: false);
    lsbActor();

    lsbPost('eligible', [$eligible->id, $noClass->id, $notTraining->id])
        ->assertOk()->assertJsonPath('data.work_order_ids', [$eligible->id]);
});

it('leaves out the commesse the actor cannot see (AC-003)', function (): void {
    lsbSetup();
    $workOrder = lsbWorkOrder('COM-0001', ['gol_corso' => 901]);
    Permission::findOrCreate('work-orders.viewCosts');
    foreach (['view', 'export'] as $ability) {
        Permission::findOrCreate("work-orders.{$ability}");
    }
    $user = User::factory()->create();
    $user->givePermissionTo(['work-orders.view', 'work-orders.export', 'work-orders.viewCosts']);
    Sanctum::actingAs($user);

    lsbPost('eligible', [$workOrder->id])->assertOk()->assertJsonPath('data.work_order_ids', []);
    lsbPost('export', [$workOrder->id])->assertUnprocessable();
});

it('refuses without viewCosts or without export (AC-005)', function (array $abilities): void {
    lsbSetup();
    $workOrder = lsbWorkOrder('COM-0001', ['gol_corso' => 901]);
    lsbActor($abilities);

    lsbPost('eligible', [$workOrder->id])->assertForbidden();
    lsbPost('export', [$workOrder->id])->assertForbidden();
})->with([
    'no viewCosts' => [['view', 'export']],
    'no export' => [['view', 'viewCosts']],
]);

it('refuses an empty selection, one above the cap and one without any prospetto (AC-005)', function (): void {
    lsbSetup();
    config(['formalab.learner_statement.bulk_export_max' => 1]);
    $eligible = lsbWorkOrder('COM-0001', ['gol_corso' => 901]);
    $noClass = lsbWorkOrder('COM-0002');
    lsbActor();

    lsbPost('export', [])->assertUnprocessable()->assertJsonValidationErrors('ids');
    lsbPost('eligible', [$eligible->id, $noClass->id])
        ->assertUnprocessable()->assertJsonPath('errors.ids.0', 'Troppe commesse selezionate per il prospetto contabilita\' discenti (massimo 1).');
    lsbPost('export', [$noClass->id])->assertUnprocessable();
});

it('does not exist while Formalab is disabled (AC-005)', function (): void {
    $workOrder = lsbWorkOrder('COM-0001', ['gol_corso' => 901]);
    lsbActor();

    lsbPost('export', [$workOrder->id])->assertNotFound();
});

it('names sheets like the legacy: forbidden characters replaced, at most 31 characters, unique (AC-006)', function (): void {
    $catalog = lsbSetup();
    $catalog['classes'] = [formalabClassPayload(901, [
        'codice' => 'A/B:C*D?[E]_UN_CODICE_MOLTO_LUNGO',
        'discenti' => [['id' => 1, 'name' => 'N', 'last_name' => 'C', 'fiscalcode' => 'TSTBLK00A01H501X', 'ore_presenza' => 10]],
    ])];
    $short = lsbWorkOrder('COM-0001', ['gol_corso' => 901]);
    $long = str_repeat('A', 27);
    $first = lsbWorkOrder('COM-'.$long.'1', ['gol_corso' => 901]);
    $second = lsbWorkOrder('COM-'.$long.'2', ['gol_corso' => 901]);
    lsbActor();

    $names = lsbBook(lsbPost('export', [$short->id, $first->id, $second->id])->assertOk())->getSheetNames();

    expect($names)->toBe(['Riepilogo', 'COM-0001 A_B_C_D__E__UN_CODICE_', 'COM-'.$long, 'COM-'.str_repeat('A', 23).' (2)']);
});
