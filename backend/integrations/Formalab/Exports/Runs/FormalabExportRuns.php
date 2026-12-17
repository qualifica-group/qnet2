<?php

declare(strict_types=1);

namespace Integrations\Formalab\Exports\Runs;

use App\Enums\ExportFormat;
use App\Enums\ExportStatus;
use App\Models\ExportRun;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Storage;
use Integrations\Formalab\Jobs\GenerateFormalabExportJob;

/**
 * Starts a Formalab workbook in the background and guards its run: the commesse are chosen at
 * request time and frozen with the user's locale, the job writes the file on the exports queue
 * (a large selection outlasts PHP-FPM's request timeout).
 */
final class FormalabExportRuns
{
    /**
     * @param  list<int>  $workOrderIds  the commesse of the file, in the order they are written
     */
    public function start(FormalabExport $export, User $actor, array $workOrderIds, string $filename): ExportRun
    {
        $run = ExportRun::query()->create([
            'resource' => $export->value,
            'user_id' => $actor->id,
            'status' => ExportStatus::Processing,
            'format' => ExportFormat::Xlsx,
            'original_filename' => $filename,
            'state' => ['work_order_ids' => $workOrderIds, 'locale' => app()->getLocale()],
        ]);

        GenerateFormalabExportJob::dispatch($run->id);

        return $run->refresh();
    }

    /**
     * A run that is not the actor's, or not a Formalab workbook, does not exist for them (404, never 403).
     */
    public function assertOwned(ExportRun $run, User $actor): void
    {
        if ($run->user_id !== $actor->id || FormalabExport::tryFrom((string) $run->getAttribute('resource')) === null) {
            throw (new ModelNotFoundException)->setModel(ExportRun::class, [$run->id]);
        }
    }

    public function assertHasFile(ExportRun $run): void
    {
        if ($run->status !== ExportStatus::Completed || $run->file_path === null
            || ! Storage::disk((string) config('exports.disk'))->exists($run->file_path)) {
            throw (new ModelNotFoundException)->setModel(ExportRun::class, [$run->id]);
        }
    }
}
