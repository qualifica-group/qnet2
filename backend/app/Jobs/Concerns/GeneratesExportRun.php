<?php

declare(strict_types=1);

namespace App\Jobs\Concerns;

use App\Enums\ExportStatus;
use App\Models\ExportRun;
use Throwable;

/**
 * Queue settings shared by the jobs that write an ExportRun file
 * (GenerateExportJob, GenerateRequestManagementReportJob): the dedicated
 * `exports.queue`, the `exports.job_timeout` limit and a single attempt.
 *
 * A worker that kills the job at the timeout never reaches handle()'s catch:
 * only failed() runs, so without it the run would stay `processing` forever
 * and the client would poll it endlessly.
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

        if ($run?->status === ExportStatus::Processing) {
            $run->update(['status' => ExportStatus::Failed]);
        }
    }
}
