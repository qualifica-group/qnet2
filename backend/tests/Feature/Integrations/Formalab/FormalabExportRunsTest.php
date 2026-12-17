<?php

use App\Enums\ExportFormat;
use App\Enums\ExportStatus;
use App\Models\ExportRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Integrations\Formalab\Exports\Runs\FormalabExport;
use Integrations\Formalab\Jobs\GenerateFormalabExportJob;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/*
| The Formalab workbooks generated on the exports queue (user request 2026-12-17: the synchronous
| downloads could outlast PHP-FPM's request timeout): status and download of a run.
*/

const FER_BASE = '/api/integrations/formalab/work-orders/exports';

beforeEach(function (): void {
    Storage::fake((string) config('exports.disk'));
    formalabEnable();
});

function ferActor(array $abilities = ['viewAny', 'export', 'viewCosts']): User
{
    Permission::findOrCreate('work-orders.viewCosts');
    $user = workOrderUserWith($abilities);
    Sanctum::actingAs($user);

    return $user;
}

function ferRun(User $owner, string $resource = FormalabExport::CourseSummary->value, ExportStatus $status = ExportStatus::Completed): ExportRun
{
    $path = 'exports/run.xlsx';
    Storage::disk((string) config('exports.disk'))->put($path, 'xlsx');

    return ExportRun::query()->create([
        'resource' => $resource, 'user_id' => $owner->id, 'status' => $status, 'format' => ExportFormat::Xlsx,
        'original_filename' => 'Riepilogo Corsi Formazione.xlsx', 'state' => ['work_order_ids' => [], 'locale' => 'it'],
        'file_path' => $status === ExportStatus::Completed ? $path : null,
    ]);
}

it('starts the workbook on the exports queue and answers at once', function (): void {
    Bus::fake();
    $user = ferActor();
    $workOrder = formalabGolWorkOrder(['gol_corso' => 901]);

    $this->postJson('/api/integrations/formalab/work-orders/learner-statements/export', ['ids' => [$workOrder->id]], ['Accept-Language' => 'it'])
        ->assertCreated()
        ->assertJsonPath('data.export_run.status', 'processing')
        ->assertJsonPath('data.export_run.resource', 'formalab-learner-statements');

    Bus::assertDispatched(GenerateFormalabExportJob::class, fn (GenerateFormalabExportJob $job): bool => $job->queue === config('exports.queue'));
    expect(ExportRun::query()->sole())
        ->user_id->toBe($user->id)
        ->state->toBe(['work_order_ids' => [$workOrder->id], 'locale' => 'it']);
});

it('shows and downloads the owner\'s run', function (): void {
    $run = ferRun(ferActor());

    $this->getJson(FER_BASE.'/'.$run->id)->assertOk()->assertJsonPath('data.export_run.has_file', true);
    $download = $this->get(FER_BASE.'/'.$run->id.'/download')->assertOk();

    expect($download->headers->get('content-disposition'))->toContain('Riepilogo Corsi Formazione.xlsx');
});

it('hides a run of another user or of another export (404)', function (string $resource, bool $ownRun): void {
    $actor = ferActor();
    $run = ferRun($ownRun ? $actor : User::factory()->create(), $resource);

    $this->getJson(FER_BASE.'/'.$run->id)->assertNotFound();
    $this->get(FER_BASE.'/'.$run->id.'/download')->assertNotFound();
})->with([
    'another user' => [FormalabExport::CourseSummary->value, false],
    'a generic table export' => ['work-orders', true],
]);

it('refuses a user without the costs permission (403)', function (): void {
    $run = ferRun(ferActor(['viewAny', 'export']));

    $this->getJson(FER_BASE.'/'.$run->id)->assertForbidden();
});

it('has no file to download while processing or after a failure (404)', function (ExportStatus $status): void {
    $run = ferRun(ferActor(), status: $status);

    $this->getJson(FER_BASE.'/'.$run->id)->assertOk()->assertJsonPath('data.export_run.status', $status->value);
    $this->get(FER_BASE.'/'.$run->id.'/download')->assertNotFound();
})->with([ExportStatus::Processing, ExportStatus::Failed]);
