<?php

use App\Enums\ExportStatus;
use App\Jobs\GenerateExportJob;
use App\Jobs\GenerateRequestManagementReportJob;
use App\Models\ExportRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\TimeoutExceededException;

uses(RefreshDatabase::class);

dataset('export jobs', [
    GenerateExportJob::class,
    GenerateRequestManagementReportJob::class,
]);

it('is pushed on the dedicated exports queue, never on default', function (string $jobClass) {
    expect(config('exports.queue'))->toBe('exports')
        ->and((new $jobClass(1))->queue)->toBe('exports');

    config(['exports.queue' => 'exports-test']);

    expect((new $jobClass(1))->queue)->toBe('exports-test');
})->with('export jobs');

it('runs once, with the timeout read from exports.job_timeout and below the queue retry_after', function (string $jobClass) {
    expect(config('exports.job_timeout'))->toBe(600)
        ->and(config('exports.job_timeout'))->toBeLessThan(config('queue.connections.database.retry_after'));

    config(['exports.job_timeout' => 42]);
    $job = new $jobClass(1);

    expect($job->timeout)->toBe(42)
        ->and($job->tries)->toBe(1);
})->with('export jobs');

it('moves a processing run to failed when the worker kills the job', function (string $jobClass) {
    $run = ExportRun::factory()->create(['status' => ExportStatus::Processing]);

    (new $jobClass($run->id))->failed(new TimeoutExceededException('timed out'));

    expect($run->fresh()->status)->toBe(ExportStatus::Failed);
})->with('export jobs');

it('leaves a completed run untouched when failed() runs late', function (string $jobClass) {
    $run = ExportRun::factory()->create(['status' => ExportStatus::Completed]);

    (new $jobClass($run->id))->failed(null);

    expect($run->fresh()->status)->toBe(ExportStatus::Completed);
})->with('export jobs');
