<?php

declare(strict_types=1);

namespace App\Jobs\Concerns;

use App\Models\ExportRun;
use App\Services\Exports\ExportRunGenerator;
use Throwable;

/**
 * Queue settings of the job that writes an ExportRun file in background
 * (GenerateExportJob, spec 0465): the dedicated `exports.queue`, the
 * `exports.job_timeout` limit and a single attempt.
 *
 * A worker that kills the job at the timeout never reaches the generator:
 * only failed() runs, so without it the run would stay `processing` forever
 * and its author would never be told.
 *
 * The host job provides `$exportRunId` and calls useExportQueue() from its constructor.
 */
trait GeneratesExportRun
{
    public int $tries = 1;

    public int $timeout;

    private function useExportQueue(): void
    {
        $this->timeout = (int) config('exports.job_timeout');
        $this->onQueue(config('exports.queue'));
    }

    public function failed(?Throwable $exception): void
    {
        $run = ExportRun::query()->find($this->exportRunId);

        if ($run !== null) {
            app(ExportRunGenerator::class)->fail($run);
        }
    }
}
