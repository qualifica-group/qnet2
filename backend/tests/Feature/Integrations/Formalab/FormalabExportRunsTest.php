<?php

use App\Enums\ExportMode;
use App\Enums\ExportStatus;
use App\Jobs\GenerateExportJob;
use App\Models\ExportRun;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Exports\ExportRunGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/*
| The Formalab workbooks go through the unified exports flow (spec 0465): small ones are written inside
| the request, above `exports.sync_max_work_orders` commesse they go on the exports queue; status and
| download are the unified /api/exports/runs endpoints, for the owner only.
*/

const FER_LEARNER_STATEMENTS = '/api/integrations/formalab/work-orders/learner-statements/export';

beforeEach(function (): void {
    Storage::fake((string) config('exports.disk'));
    formalabEnable();
});

function ferActor(array $abilities = ['view', 'export', 'viewCosts']): User
{
    Permission::findOrCreate('work-orders.viewCosts');
    $user = workOrderUserWith($abilities);
    Sanctum::actingAs($user);

    return $user;
}

it('writes a small selection inside the request, with the locale and the commesse frozen in the run', function (): void {
    Queue::fake();
    $user = ferActor();
    $workOrder = formalabGolWorkOrder(['gol_corso' => 901]);

    $this->postJson(FER_LEARNER_STATEMENTS, ['ids' => [$workOrder->id]], ['Accept-Language' => 'it'])
        ->assertCreated()
        ->assertJsonPath('data.export_run.status', 'completed')
        ->assertJsonPath('data.export_run.mode', 'sync')
        ->assertJsonPath('data.export_run.resource', 'formalab-learner-statements')
        ->assertJsonPath('data.export_run.label', __('exports.labels.formalab-learner-statements'));

    Queue::assertNothingPushed();
    expect(ExportRun::query()->sole())
        ->user_id->toBe($user->id)
        ->locale->toBe('it')
        ->state->toBe(['work_order_ids' => [$workOrder->id]]);
});

it('puts a selection above the commesse threshold on the exports queue and answers at once', function (): void {
    Queue::fake();
    ferActor();
    $first = formalabGolWorkOrder(['gol_corso' => 901]);
    $others = WorkOrder::factory()->count((int) config('exports.sync_max_work_orders'))->create();
    $ids = [$first->id, ...$others->pluck('id')->all()];

    $this->postJson(FER_LEARNER_STATEMENTS, ['ids' => $ids])
        ->assertCreated()
        ->assertJsonPath('data.export_run.status', 'processing')
        ->assertJsonPath('data.export_run.mode', 'async');

    Queue::assertPushed(GenerateExportJob::class, fn (GenerateExportJob $job): bool => $job->queue === config('exports.queue'));
    expect(ExportRun::query()->sole()->mode)->toBe(ExportMode::Async);
});

it('writes the same workbook when the queued job runs, and hands it to the owner only', function (): void {
    Queue::fake();
    $owner = ferActor();
    $workOrder = formalabGolWorkOrder(['gol_corso' => 901]);
    config(['exports.sync_max_work_orders' => 0]);

    $runId = $this->postJson(FER_LEARNER_STATEMENTS, ['ids' => [$workOrder->id]])->assertCreated()->json('data.export_run.id');
    expect(ExportRun::query()->findOrFail($runId)->status)->toBe(ExportStatus::Processing);

    (new GenerateExportJob($runId))->handle(app(ExportRunGenerator::class));

    $download = $this->get("/api/exports/runs/{$runId}/download")->assertOk();
    expect($download->headers->get('content-disposition'))->toContain('prospetto_contabile_discenti_')
        ->and(ExportRun::query()->findOrFail($runId)->user_id)->toBe($owner->id);

    Sanctum::actingAs(User::factory()->create());
    $this->getJson("/api/exports/runs/{$runId}")->assertNotFound();
    $this->get("/api/exports/runs/{$runId}/download")->assertNotFound();
});

it('refuses to start a workbook without the costs permission (403)', function (): void {
    ferActor(['view', 'export']);
    $workOrder = formalabGolWorkOrder(['gol_corso' => 901]);

    $this->postJson(FER_LEARNER_STATEMENTS, ['ids' => [$workOrder->id]])->assertForbidden();

    expect(ExportRun::query()->count())->toBe(0);
});
