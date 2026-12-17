<?php

declare(strict_types=1);

namespace App\Services\Exports;

use App\Enums\ExportMode;
use App\Enums\ExportStatus;
use App\Exports\Runs\ExportKindRegistry;
use App\Models\ExportRun;
use App\Models\User;
use App\Notifications\ExportFinishedNotification;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * The only place that writes an export file (spec 0465, D-3), inside the request or on the exports queue. The run
 * carries everything the kind needs: the actor (row scopes read the auth guard and are fail-closed), the locale (no
 * SetLocale middleware on a worker) and the frozen input. A background run tells its author how it ended.
 */
final class ExportRunGenerator
{
    public function __construct(private readonly ExportKindRegistry $kinds) {}

    public function generate(ExportRun $run): void
    {
        // Step 1: the actor and the locale of the request that started the run
        /** @var User $actor */
        $actor = User::query()->findOrFail($run->user_id);
        Auth::setUser($actor);
        App::setLocale($run->locale ?? (string) config('app.locale'));

        // Step 2: the file, on a private non-guessable path
        $disk = Storage::disk((string) config('exports.disk'));
        $directory = (string) config('exports.directory');
        $disk->makeDirectory($directory);
        $path = $directory.'/'.Str::uuid().'.'.$run->format->extension();

        try {
            $count = $this->kinds->resolve($run->resource)->write($run, $actor, $disk->path($path));
        } catch (Throwable $exception) {
            report($exception);
            $disk->delete($path);
            $this->fail($run);

            return;
        }

        // Step 3: ready to download, and the author is told when it ran in background
        $run->update([
            'file_path' => $path,
            'row_count' => $count,
            'status' => ExportStatus::Completed,
            'completed_at' => now(),
        ]);
        $this->notify($run);
    }

    /**
     * A run still in progress ends as failed, with a message fit for the user (the cause stays in the log).
     */
    public function fail(ExportRun $run): void
    {
        if ($run->status !== ExportStatus::Processing) {
            return;
        }

        $run->update(['status' => ExportStatus::Failed, 'error_message' => __('exports.failed_message')]);
        $this->notify($run);
    }

    private function notify(ExportRun $run): void
    {
        if ($run->mode !== ExportMode::Async) {
            return;
        }

        $run->user?->notify(new ExportFinishedNotification((string) $run->label, $run->status));
    }
}
