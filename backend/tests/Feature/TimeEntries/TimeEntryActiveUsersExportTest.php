<?php

use App\Jobs\GenerateExportJob;
use App\Models\AbsenceRequest;
use App\Models\AbsenceType;
use App\Models\Task;
use App\Models\TaskType;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| POST /api/time-entries/exports/active-users (spec 0444)
|--------------------------------------------------------------------------
| Week Mon 2026-09-14 .. Sun 2026-09-20, "today" Mon 2026-09-21. Base target
| 480 (config default, no employment profile).
*/

const ACTIVE_USERS_EXPORT_URL = '/api/time-entries/exports/active-users?date_from=2026-09-14&date_to=2026-09-20';

beforeEach(function () {
    Storage::fake('local');
    $this->travelTo('2026-09-21 10:00:00');
});

/**
 * POST of an export start with the parameters of the former GET query string in the JSON body (spec 0465).
 */
function activeUsersExportRequest(string $url): TestResponse
{
    [$path, $query] = explode('?', $url.'?');
    parse_str($query, $body);

    return test()->postJson($path, $body);
}

function activeUsersExportActor(bool $withPermission = true): User
{
    foreach (['viewAny', 'exportActiveUsers'] as $ability) {
        Permission::findOrCreate("time-entries.{$ability}");
    }

    $user = User::factory()->create(['name' => 'Zeta Controller']);
    $user->givePermissionTo('time-entries.viewAny');

    if ($withPermission) {
        $user->givePermissionTo('time-entries.exportActiveUsers');
    }

    return $user;
}

function activeUsersExportBook(TestResponse $response): Spreadsheet
{
    $path = tempnam(sys_get_temp_dir(), 'active-users-export-test-').'.xlsx';
    file_put_contents($path, $response->streamedContent());
    $spreadsheet = IOFactory::load($path);
    unlink($path);

    return $spreadsheet;
}

function activeUsersExportSheet(TestResponse $response, string $title): Worksheet
{
    return activeUsersSheetByTitle(activeUsersExportBook($response), $title);
}

function activeUsersSheetByTitle(Spreadsheet $spreadsheet, string $title): Worksheet
{
    $sheet = $spreadsheet->getSheetByName($title);

    if ($sheet === null) {
        throw new RuntimeException("Sheet \"{$title}\" not found");
    }

    return $sheet;
}

/**
 * The data rows below the header (row 4), as lists of cell values.
 *
 * @return list<list<mixed>>
 */
function activeUsersDataRows(Worksheet $sheet): array
{
    $rows = [];
    $columns = Coordinate::columnIndexFromString($sheet->getHighestColumn());

    for ($row = 5; $row <= $sheet->getHighestRow(); $row++) {
        $rows[] = array_map(fn (int $col) => $sheet->getCell([$col, $row])->getValue(), range(1, $columns));
    }

    return array_values(array_filter($rows, fn (array $values): bool => $values[0] !== null));
}

function activeUsersSummaryRow(Worksheet $sheet, string $name): array
{
    $row = collect(activeUsersDataRows($sheet))->first(fn (array $values): bool => $values[0] === $name);

    if ($row === null) {
        throw new RuntimeException("Summary row \"{$name}\" not found");
    }

    return $row;
}

it('AC-001: without time-entries.exportActiveUsers the export is 403 JSON', function () {
    Sanctum::actingAs(activeUsersExportActor(withPermission: false));

    activeUsersExportRequest(ACTIVE_USERS_EXPORT_URL)->assertForbidden()->assertJsonPath('success', false);
});

it('AC-002: the summary lists every active user, also without entries, and no inactive or API service user', function () {
    $actor = activeUsersExportActor();
    User::factory()->create(['name' => 'Anna Active']);
    User::factory()->inactive()->create(['name' => 'Ivo Inactive']);
    User::factory()->serviceAccount()->create(['name' => 'Bot Client']);
    Sanctum::actingAs($actor);

    $response = downloadStartedExport(activeUsersExportRequest(ACTIVE_USERS_EXPORT_URL));

    expect($response->headers->get('Content-Disposition'))->toContain('report_filtrato_tutti_utenti_2026-09-14_2026-09-20.xlsx');

    $names = array_column(activeUsersDataRows(activeUsersExportSheet($response, 'Riepilogo')), 0);

    expect($names)->toBe(['Anna Active', 'Zeta Controller']);
});

it('AC-003: expected, tracked, absence and short days follow the team pulse formulas', function () {
    $actor = activeUsersExportActor();
    $worker = User::factory()->create(['name' => 'Mario Rossi']);
    TimeEntry::factory()->forUser($worker)->onDate('2026-09-14')->create(['minutes' => 480]);
    TimeEntry::factory()->forUser($worker)->onDate('2026-09-15')->create(['minutes' => 240]);
    AbsenceRequest::factory()->forUser($worker)->approved()->create([
        'absence_type_id' => AbsenceType::factory()->create(['name' => 'Ferie'])->id,
        'is_full_day' => true,
        'starts_on' => '2026-09-16',
        'ends_on' => '2026-09-16',
    ]);
    Sanctum::actingAs($actor);

    $book = activeUsersExportBook(downloadStartedExport(activeUsersExportRequest(ACTIVE_USERS_EXPORT_URL)));
    $summary = activeUsersSummaryRow(activeUsersSheetByTitle($book, 'Riepilogo'), 'Mario Rossi');

    // H..W: ore/giorno, giorni lavorativi, con registrazioni, senza, sotto obiettivo, ore assenza,
    // previste, registrate, in giorni non lavorativi, differenza, copertura, registrazioni,
    // da task/commesse, % da task/commesse, ultima, esito.
    expect(array_slice($summary, 7))->toEqual([
        8, 5, 2, 2, 1, 8, 32, 12, 0, -20, 0.375, 2, 0, 0, ExcelDate::stringToExcel('2026-09-15'), 'Da verificare',
    ]);

    $days = collect(activeUsersDataRows(activeUsersSheetByTitle($book, 'Giorni da verificare')))
        ->filter(fn (array $row): bool => $row[0] === 'Mario Rossi')
        ->map(fn (array $row): array => [ExcelDate::excelToDateTimeObject($row[1])->format('Y-m-d'), $row[2], $row[3], $row[4], $row[5], $row[6]])
        ->values()
        ->all();

    expect($days)->toEqual([
        ['2026-09-15', 'Martedì', 8, 4, 4, 'Sotto obiettivo'],
        ['2026-09-17', 'Giovedì', 8, 0, 8, 'Nessuna registrazione'],
        ['2026-09-18', 'Venerdì', 8, 0, 8, 'Nessuna registrazione'],
    ]);
});

it('AC-004: days after today give no expected hours and no rows to check', function () {
    $this->travelTo('2026-09-16 10:00:00');
    $actor = activeUsersExportActor();
    Sanctum::actingAs($actor);

    $response = downloadStartedExport(activeUsersExportRequest(ACTIVE_USERS_EXPORT_URL));
    expect($response->headers->get('Content-Disposition'))->toContain('report_filtrato_tutti_utenti_2026-09-14_2026-09-16.xlsx');

    $summary = activeUsersSummaryRow(activeUsersExportSheet($response, 'Riepilogo'), 'Zeta Controller');

    // Working days Mon..Wed only, 24 expected hours.
    expect($summary[8])->toBe(3)->and($summary[13])->toEqual(24);
});

it('AC-004: a period wholly in the future lists the users with nothing to check', function () {
    Sanctum::actingAs(activeUsersExportActor());

    $response = downloadStartedExport(activeUsersExportRequest('/api/time-entries/exports/active-users?date_from=2026-10-05&date_to=2026-10-09'));
    $summary = activeUsersSummaryRow(activeUsersExportSheet($response, 'Riepilogo'), 'Zeta Controller');

    expect($summary[8])->toBe(0)->and($summary[22])->toBe('OK');
});

it('AC-005: hours on Saturday are reported apart and stay out of the coverage', function () {
    $actor = activeUsersExportActor();
    $worker = User::factory()->create(['name' => 'Sara Sabato']);
    foreach (['2026-09-14', '2026-09-15', '2026-09-16', '2026-09-17', '2026-09-18'] as $date) {
        TimeEntry::factory()->forUser($worker)->onDate($date)->create(['minutes' => 480]);
    }
    TimeEntry::factory()->forUser($worker)->onDate('2026-09-19')->create(['minutes' => 120]);
    Sanctum::actingAs($actor);

    $summary = activeUsersSummaryRow(activeUsersExportSheet(downloadStartedExport(activeUsersExportRequest(ACTIVE_USERS_EXPORT_URL)), 'Riepilogo'), 'Sara Sabato');

    // Registrate 42, di cui 2 in giorni non lavorativi, differenza 0, copertura 100%, esito OK.
    expect([$summary[14], $summary[15], $summary[16], $summary[17], $summary[22]])->toEqual([42, 2, 0, 1, 'OK']);
});

it('AC-006: a period over the maximum range is 422', function () {
    Sanctum::actingAs(activeUsersExportActor());

    activeUsersExportRequest('/api/time-entries/exports/active-users?date_from=2024-01-01&date_to=2026-09-20')->assertUnprocessable();
});

it('AC-007: the list meta exposes can_export_active_users', function (bool $granted) {
    Sanctum::actingAs(activeUsersExportActor(withPermission: $granted));

    $this->getJson('/api/time-entries?date_from=2026-09-14&date_to=2026-09-14')
        ->assertOk()
        ->assertJsonPath('meta.can_export_active_users', $granted);
})->with([true, false]);

it('D-1: the migration grants the permission to the roles holding the monthly export only', function () {
    $monthly = Permission::findOrCreate('time-entries.exportMonthly');
    $hr = Role::create(['name' => 'hr-test'])->givePermissionTo($monthly);
    $other = Role::create(['name' => 'senza-export-mensile']);
    Permission::where('name', 'time-entries.exportActiveUsers')->delete();

    (require database_path('migrations/2027_01_02_100000_add_time_entries_export_active_users_permission.php'))->up();
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    expect($hr->fresh()->hasPermissionTo('time-entries.exportActiveUsers'))->toBeTrue()
        ->and($other->fresh()->hasPermissionTo('time-entries.exportActiveUsers'))->toBeFalse();
});

it('AC-008: the entry filters of the segnatempo narrow the hours of every user', function () {
    $actor = activeUsersExportActor();
    $worker = User::factory()->create(['name' => 'Mario Rossi']);
    $meeting = TaskType::factory()->create();
    TimeEntry::factory()->forUser($worker)->onDate('2026-09-14')->create(['minutes' => 120, 'task_type_id' => $meeting->id]);
    TimeEntry::factory()->forUser($worker)->onDate('2026-09-14')->create(['minutes' => 360]);
    Sanctum::actingAs($actor);

    $response = downloadStartedExport(activeUsersExportRequest(ACTIVE_USERS_EXPORT_URL."&task_type_ids[]={$meeting->id}"));
    $summary = activeUsersSummaryRow(activeUsersExportSheet($response, 'Riepilogo'), 'Mario Rossi');

    // Registrate 2 ore (solo il tipo filtrato), giorni con registrazioni 1.
    expect($summary[14])->toEqual(2)->and($summary[9])->toBe(1);
});

it('AC-009: the day filters keep only the matching days, as in the day list', function () {
    $actor = activeUsersExportActor();
    $worker = User::factory()->create(['name' => 'Mario Rossi']);
    TimeEntry::factory()->forUser($worker)->onDate('2026-09-14')->create(['minutes' => 480]);
    TimeEntry::factory()->forUser($worker)->onDate('2026-09-15')->create(['minutes' => 240]);
    Sanctum::actingAs($actor);

    $book = activeUsersExportBook(downloadStartedExport(activeUsersExportRequest(ACTIVE_USERS_EXPORT_URL.'&daily_statuses[]=under_target')));
    $summary = activeUsersSummaryRow(activeUsersSheetByTitle($book, 'Riepilogo'), 'Mario Rossi');
    $days = collect(activeUsersDataRows(activeUsersSheetByTitle($book, 'Giorni da verificare')))
        ->filter(fn (array $row): bool => $row[0] === 'Mario Rossi')
        ->map(fn (array $row): string => ExcelDate::excelToDateTimeObject($row[1])->format('Y-m-d'))
        ->values()
        ->all();

    // Lunedi' (in target) escluso: restano martedi' sotto target e mer-ven senza registrazioni.
    expect($summary[8])->toBe(4)
        ->and($summary[14])->toEqual(4)
        ->and($days)->toBe(['2026-09-15', '2026-09-16', '2026-09-17', '2026-09-18']);
});

it('AC-010: counts the entries tied to a task or a work order and their share of all entries', function () {
    $actor = activeUsersExportActor();
    $worker = User::factory()->create(['name' => 'Mario Rossi']);
    $workOrder = WorkOrder::factory()->create();
    TimeEntry::factory()->forUser($worker)->onDate('2026-09-14')->create(['task_id' => Task::factory()->create()->id]);
    TimeEntry::factory()->forUser($worker)->onDate('2026-09-15')->create(['work_order_id' => $workOrder->id]);
    TimeEntry::factory()->forUser($worker)->onDate('2026-09-16')->create();
    TimeEntry::factory()->forUser($worker)->onDate('2026-09-17')->create();
    Sanctum::actingAs($actor);

    $sheet = activeUsersExportSheet(downloadStartedExport(activeUsersExportRequest(ACTIVE_USERS_EXPORT_URL)), 'Riepilogo');
    $summary = activeUsersSummaryRow($sheet, 'Mario Rossi');
    $withoutEntries = activeUsersSummaryRow($sheet, 'Zeta Controller');

    // Registrazioni 4, da task/commesse 2, 50%; senza registrazioni la percentuale resta vuota.
    expect(array_slice($summary, 18, 3))->toEqual([4, 2, 0.5])
        ->and($sheet->getCell('U5')->getStyle()->getNumberFormat()->getFormatCode())->toBe(NumberFormat::FORMAT_PERCENTAGE)
        ->and(array_slice($withoutEntries, 18, 3))->toEqual([0, 0, null]);
});

it('spec 0465: above exports.sync_max_rows the active users export starts in the background', function () {
    Queue::fake();
    config(['exports.sync_max_rows' => -1]);
    Sanctum::actingAs(activeUsersExportActor());

    activeUsersExportRequest(ACTIVE_USERS_EXPORT_URL)->assertCreated()
        ->assertJsonPath('data.export_run.status', 'processing')
        ->assertJsonPath('data.export_run.mode', 'async');

    Queue::assertPushed(GenerateExportJob::class);
});
