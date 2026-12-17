<?php

use App\Enums\ExportFormat;
use App\Enums\ExportMode;
use App\Enums\ExportStatus;
use App\Exports\Runs\ExportKind;
use App\Jobs\GenerateExportJob;
use App\Models\BusinessFunction;
use App\Models\ExportRun;
use App\Models\User;
use App\Notifications\ExportFinishedNotification;
use App\Services\Exports\ExportRunGenerator;
use App\Services\Exports\ExportRunner;
use App\Tables\ExportRunsTableDefinition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Stubs\StubExportTableDefinition;

uses(RefreshDatabase::class);

/*
| Spec 0465: the unified export runs. A run is its author's alone (404 for anyone else, no permission beyond being
| signed in), a background run tells its author how it ended, and the retention removes old files.
*/

beforeEach(function () {
    Storage::fake('local');
    config(['tables.definitions' => ['stub-exports' => StubExportTableDefinition::class]]);
});

function storedRun(User $owner, array $attributes = []): ExportRun
{
    $run = ExportRun::factory()->completed()->create(['user_id' => $owner->id, ...$attributes]);
    if ($run->file_path !== null) {
        Storage::disk('local')->put($run->file_path, "name\nAlpha\n");
    }

    return $run;
}

// AC-003 / AC-004: the outcome of a background run reaches its author

it('notifies the author of a background run once it is completed', function () {
    Notification::fake();
    $actor = User::factory()->create();
    BusinessFunction::factory()->count(3)->create();
    $run = ExportRun::factory()->create(['user_id' => $actor->id, 'mode' => ExportMode::Async]);

    (new GenerateExportJob($run->id))->handle(app(ExportRunGenerator::class));

    expect($run->fresh())
        ->status->toBe(ExportStatus::Completed)
        ->row_count->toBe(3)
        ->completed_at->not->toBeNull();
    Notification::assertSentTo($actor, ExportFinishedNotification::class, function (ExportFinishedNotification $notification) use ($actor): bool {
        $data = $notification->toArray($actor);

        return $data['action_url'] === '/exports' && $data['level'] === 'success';
    });
});

it('notifies a failed background run with a message for the user, never the internal error', function () {
    Notification::fake();
    $actor = User::factory()->create();
    config(['tables.definitions' => []]);
    $run = ExportRun::factory()->create(['user_id' => $actor->id, 'mode' => ExportMode::Async]);

    (new GenerateExportJob($run->id))->handle(app(ExportRunGenerator::class));

    expect($run->fresh())->status->toBe(ExportStatus::Failed)->error_message->toBe(__('exports.failed_message'));
    Notification::assertSentTo($actor, ExportFinishedNotification::class, function (ExportFinishedNotification $notification) use ($actor): bool {
        $data = $notification->toArray($actor);

        return $data['level'] === 'warning' && ! str_contains((string) $data['message'], 'stub-exports');
    });
});

it('does not notify a run written inside the request', function () {
    Notification::fake();
    $run = ExportRun::factory()->create(['mode' => ExportMode::Sync]);

    app(ExportRunGenerator::class)->generate($run);

    expect($run->fresh()->status)->toBe(ExportStatus::Completed);
    Notification::assertNothingSent();
});

it('sends the email only to a user who wants email notifications', function (bool $wantsEmail, array $channels) {
    $actor = User::factory()->create(['email_notifications_enabled' => $wantsEmail]);

    expect((new ExportFinishedNotification('Esporta Aziende', ExportStatus::Completed))->via($actor))->toBe($channels);
})->with([
    'email on' => [true, ['database', 'mail']],
    'email off' => [false, ['database']],
]);

// AC-007: show / download

it('shows the own run and 404s for another user\'s run', function () {
    $owner = User::factory()->create();
    $run = storedRun($owner);

    Sanctum::actingAs($owner);
    $this->getJson("/api/exports/runs/{$run->id}")
        ->assertOk()
        ->assertJsonPath('data.export_run.has_file', true)
        ->assertJsonPath('data.export_run.downloaded_at', null)
        ->assertJsonMissingPath('data.export_run.file_path');

    Sanctum::actingAs(User::factory()->create());
    $this->getJson("/api/exports/runs/{$run->id}")->assertNotFound();
    $this->getJson("/api/exports/runs/{$run->id}/download")->assertNotFound();
    $this->deleteJson("/api/exports/runs/{$run->id}")->assertNotFound();
});

it('streams the file and remembers only the first download', function () {
    $owner = User::factory()->create();
    $run = storedRun($owner);
    Sanctum::actingAs($owner);

    $response = $this->get("/api/exports/runs/{$run->id}/download")->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv')
        ->and($response->headers->get('content-disposition'))->toContain($run->original_filename);
    $first = $run->fresh()->downloaded_at;
    expect($first)->not->toBeNull();

    $this->travel(5)->minutes();
    $this->get("/api/exports/runs/{$run->id}/download")->assertOk();
    expect($run->fresh()->downloaded_at->equalTo($first))->toBeTrue();
});

it('404s the download of a run without a file', function (array $attributes) {
    $owner = User::factory()->create();
    $run = ExportRun::factory()->create(['user_id' => $owner->id, ...$attributes]);
    Sanctum::actingAs($owner);

    $this->get("/api/exports/runs/{$run->id}/download")->assertNotFound();
})->with([
    'processing' => [['status' => ExportStatus::Processing]],
    'failed' => [['status' => ExportStatus::Failed]],
    'expired' => [['status' => ExportStatus::Expired]],
    'completed, file gone' => [['status' => ExportStatus::Completed, 'file_path' => 'exports/missing.csv']],
]);

// AC-008: delete

it('deletes a finished run with its file and refuses one still in progress', function () {
    $owner = User::factory()->create();
    $run = storedRun($owner);
    $processing = ExportRun::factory()->create(['user_id' => $owner->id]);
    Sanctum::actingAs($owner);

    $this->deleteJson("/api/exports/runs/{$processing->id}")->assertStatus(422);
    $this->deleteJson("/api/exports/runs/{$run->id}")->assertOk();

    expect(ExportRun::query()->find($run->id))->toBeNull()
        ->and(ExportRun::query()->find($processing->id))->not->toBeNull();
    Storage::disk('local')->assertMissing($run->file_path);
});

it('deletes only the own runs already downloaded', function () {
    $owner = User::factory()->create();
    $downloaded = storedRun($owner, ['downloaded_at' => now()]);
    $fresh = storedRun($owner);
    $foreign = storedRun(User::factory()->create(), ['downloaded_at' => now()]);
    Sanctum::actingAs($owner);

    $this->deleteJson('/api/exports/runs/downloaded')->assertOk()->assertJsonPath('data.deleted', 1);

    expect(ExportRun::query()->pluck('id')->all())->toEqualCanonicalizing([$fresh->id, $foreign->id]);
    Storage::disk('local')->assertMissing($downloaded->file_path);
});

// AC-010: counters

it('counts only the own runs in progress and ready to download', function () {
    $owner = User::factory()->create();
    ExportRun::factory()->create(['user_id' => $owner->id]);
    storedRun($owner);
    storedRun($owner, ['downloaded_at' => now()]);
    ExportRun::factory()->create(['user_id' => $owner->id, 'status' => ExportStatus::Failed]);
    ExportRun::factory()->create();
    Sanctum::actingAs($owner);

    $this->getJson('/api/exports/runs/summary')
        ->assertOk()
        ->assertJsonPath('data.processing', 1)
        ->assertJsonPath('data.ready', 1);
});

it('requires authentication', function () {
    $this->getJson('/api/exports/runs/summary')->assertUnauthorized();
});

// AC-009: retention

it('expires the old completed runs and removes the old failed ones', function () {
    config(['exports.retention_days' => 7]);
    $old = storedRun(User::factory()->create(), ['completed_at' => now()->subDays(8)]);
    $recent = storedRun(User::factory()->create(), ['completed_at' => now()->subDays(2)]);
    $oldFailed = ExportRun::factory()->failed()->create(['created_at' => now()->subDays(8)]);
    $processing = ExportRun::factory()->create(['created_at' => now()->subDays(8)]);

    $this->artisan('exports:prune')->assertSuccessful();

    expect($old->fresh())->status->toBe(ExportStatus::Expired)->file_path->toBeNull()
        ->and($recent->fresh()->status)->toBe(ExportStatus::Completed)
        ->and(ExportRun::query()->find($oldFailed->id))->toBeNull()
        ->and($processing->fresh()->status)->toBe(ExportStatus::Processing);
    Storage::disk('local')->assertMissing($old->file_path);
    Storage::disk('local')->assertExists($recent->file_path);
});

// AC-011: the "I miei export" table

it('lists only the own runs, the newest first, with the row actions of their state', function () {
    $owner = User::factory()->create();
    $older = storedRun($owner, ['created_at' => now()->subHour(), 'label' => 'Esporta Aziende']);
    $processing = ExportRun::factory()->create(['user_id' => $owner->id, 'label' => 'Prospetto discenti']);
    ExportRun::factory()->create(['label' => 'Altrui']);
    Sanctum::actingAs($owner);
    config(['tables.definitions.export-runs' => ExportRunsTableDefinition::class]);

    $rows = $this->postJson('/api/tables/export-runs/rows', ['startRow' => 0, 'endRow' => 25])->assertOk()->json('items');

    expect(array_column($rows, 'id'))->toBe([$processing->id, $older->id])
        ->and($rows[0]['actions'])->toBe([])
        ->and($rows[1]['actions'])->toBe(['download', 'delete'])
        ->and($rows[1]['is_new'])->toBeTrue();
});

it('deletes the own finished runs from the table, skipping the ones in progress and the others\' ones', function () {
    $owner = User::factory()->create();
    $done = storedRun($owner);
    $processing = ExportRun::factory()->create(['user_id' => $owner->id]);
    $foreign = storedRun(User::factory()->create());
    Sanctum::actingAs($owner);
    config(['tables.definitions.export-runs' => ExportRunsTableDefinition::class]);

    $this->postJson('/api/tables/export-runs/bulk-delete', ['ids' => [$done->id, $processing->id, $foreign->id]])
        ->assertOk()
        ->assertJsonPath('data.deleted', 1);

    expect(ExportRun::query()->pluck('id')->all())->toEqualCanonicalizing([$processing->id, $foreign->id]);
    Storage::disk('local')->assertMissing($done->file_path);
});

it('leaves no run behind when the export cannot be sized', function () {
    $actor = User::factory()->create();
    config(['exports.kinds' => ['broken-kind' => BrokenEstimateExport::class]]);

    expect(fn () => app(ExportRunner::class)->start($actor, 'broken-kind', 'Rotto', ExportFormat::Csv, 'rotto.csv', []))
        ->toThrow(RuntimeException::class);

    expect(ExportRun::query()->count())->toBe(0);
});

final class BrokenEstimateExport implements ExportKind
{
    public function estimate(ExportRun $run, User $actor): ?int
    {
        throw new RuntimeException('cannot size');
    }

    public function syncLimit(): int
    {
        return 0;
    }

    public function write(ExportRun $run, User $actor, string $path): int
    {
        return 0;
    }
}
