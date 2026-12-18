<?php

namespace App\Jobs;

use App\Jobs\Concerns\GeneratesExportRun;
use App\Models\ExportRun;
use App\Services\Exports\ExportRunGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Background generation of any export run (spec 0014, 0465 D-2): the kind is read from the run, the writing and the
 * outcome (completed / failed + notification) belong to ExportRunGenerator. On the dedicated exports queue with a
 * bounded timeout (GeneratesExportRun), whose failed() closes a run the worker killed.
 */
class GenerateExportJob implements ShouldQueue
{
    use Dispatchable, GeneratesExportRun, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private readonly int $exportRunId)
    {
        $this->useExportQueue();
    }

    public function handle(ExportRunGenerator $generator): void
    {
        // Under the sync queue driver the job runs inside the request: lift PHP's per-script limit.
        set_time_limit(0);

        $generator->generate(ExportRun::query()->findOrFail($this->exportRunId));
    }
}
