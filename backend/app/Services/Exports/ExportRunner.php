<?php

declare(strict_types=1);

namespace App\Services\Exports;

use App\Enums\ExportFormat;
use App\Enums\ExportMode;
use App\Enums\ExportStatus;
use App\Exports\Runs\ExportKindRegistry;
use App\Jobs\GenerateExportJob;
use App\Models\ExportRun;
use App\Models\User;
use Throwable;

/**
 * Starts a data export (spec 0465, D-2): the run is created with the frozen input, then the file is written inside
 * the request when the kind's estimate fits its sync limit (downloaded at once), otherwise on the exports queue.
 */
final class ExportRunner
{
    public function __construct(
        private readonly ExportKindRegistry $kinds,
        private readonly ExportRunGenerator $generator,
    ) {}

    /**
     * @param  string  $resource  the kind: a table domain or a key of config('exports.kinds')
     * @param  array<string, mixed>  $state  the validated input the kind writes the file from
     */
    public function start(User $actor, string $resource, string $label, ExportFormat $format, string $filename, array $state): ExportRun
    {
        // Step 1: the run, frozen with the actor's locale
        $run = ExportRun::query()->create([
            'resource' => $resource,
            'label' => $label,
            'user_id' => $actor->id,
            'status' => ExportStatus::Processing,
            'mode' => ExportMode::Async,
            'locale' => app()->getLocale(),
            'format' => $format,
            'original_filename' => $filename,
            'state' => $state,
        ]);

        // Step 2: small enough for the request, or the exports queue (a run that cannot be sized never started)
        $kind = $this->kinds->resolve($resource);
        try {
            $estimate = $kind->estimate($run, $actor);
        } catch (Throwable $exception) {
            $run->delete();

            throw $exception;
        }

        if ($estimate !== null && $estimate <= $kind->syncLimit()) {
            $run->update(['mode' => ExportMode::Sync]);
            $this->generator->generate($run);
        } else {
            GenerateExportJob::dispatch($run->id);
        }

        return $run->refresh();
    }
}
