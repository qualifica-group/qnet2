<?php

declare(strict_types=1);

namespace Integrations\Formalab\Jobs;

use App\Enums\ExportStatus;
use App\Jobs\Concerns\GeneratesExportRun;
use App\Models\ExportRun;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Integrations\Formalab\Exports\Runs\FormalabExport;
use Integrations\Formalab\Exports\Runs\FormalabExportWriter;
use Throwable;

/**
 * Writes a Formalab workbook (learners' statements or course summary) of an ExportRun on the
 * exports queue. The actor and the locale come from the run: a worker has neither an
 * authenticated user nor the SetLocale middleware.
 */
class GenerateFormalabExportJob implements ShouldQueue
{
    use Dispatchable, GeneratesExportRun, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private readonly int $exportRunId)
    {
        $this->useExportQueue();
    }

    public function handle(FormalabExportWriter $writer): void
    {
        // Under the sync driver the job runs inside the request: lift PHP's per-script limit.
        set_time_limit(0);

        /** @var ExportRun $run */
        $run = ExportRun::query()->findOrFail($this->exportRunId);

        try {
            // Step 1: the actor and the locale frozen with the run
            /** @var array{work_order_ids: list<int>, locale: string} $state */
            $state = $run->state;
            /** @var User $actor */
            $actor = User::query()->findOrFail($run->user_id);
            Auth::setUser($actor);
            App::setLocale($state['locale']);

            // Step 2: the workbook, in the exports directory
            $disk = Storage::disk((string) config('exports.disk'));
            $directory = (string) config('exports.directory');
            $disk->makeDirectory($directory);
            $path = $directory.'/'.Str::uuid().'.'.$run->format->extension();
            $export = FormalabExport::from((string) $run->getAttribute('resource'));
            $count = $writer->write($export, $state['work_order_ids'], $actor, $disk->path($path));

            // Step 3: the run is ready to download
            $run->update(['file_path' => $path, 'row_count' => $count, 'status' => ExportStatus::Completed]);
        } catch (Throwable $exception) {
            $run->update(['status' => ExportStatus::Failed]);

            throw $exception;
        }
    }
}
