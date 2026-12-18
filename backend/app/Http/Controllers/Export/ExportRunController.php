<?php

declare(strict_types=1);

namespace App\Http\Controllers\Export;

use App\Enums\ExportStatus;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Resources\ExportRunResource;
use App\Models\ExportRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * The user's own export runs, whatever started them (spec 0465, D-4/D-5): status, download, delete and the counters
 * of "I miei export". A run of another user does not exist for the actor (404, never 403); no permission beyond
 * being signed in: the export was authorized when it started.
 */
class ExportRunController extends BaseApiController
{
    /**
     * GET /api/exports/runs/summary.
     */
    public function summary(Request $request): JsonResponse
    {
        try {
            $runs = $this->ownRuns($request);

            return $this->ok([
                'processing' => (clone $runs)->where('status', ExportStatus::Processing)->count(),
                'ready' => (clone $runs)->where('status', ExportStatus::Completed)->whereNotNull('file_path')->whereNull('downloaded_at')->count(),
            ]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * GET /api/exports/runs/{exportRun}.
     */
    public function show(Request $request, ExportRun $exportRun): JsonResponse
    {
        try {
            $this->assertOwned($request, $exportRun);

            return $this->ok(['export_run' => new ExportRunResource($exportRun)]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['exportRun' => $exportRun->id]);
        }
    }

    /**
     * GET /api/exports/runs/{exportRun}/download: the first download is remembered (the "Nuovo" badge goes away).
     */
    public function download(Request $request, ExportRun $exportRun): StreamedResponse|JsonResponse
    {
        try {
            // Step 1: the actor's run, with its file still there
            $this->assertOwned($request, $exportRun);
            $disk = Storage::disk((string) config('exports.disk'));
            if (! $exportRun->hasFile() || ! $disk->exists((string) $exportRun->file_path)) {
                throw (new ModelNotFoundException)->setModel(ExportRun::class, [$exportRun->id]);
            }

            // Step 2: remember the first download, then stream the file
            if ($exportRun->downloaded_at === null) {
                $exportRun->update(['downloaded_at' => now()]);
            }

            return $disk->download((string) $exportRun->file_path, $exportRun->original_filename, ['Content-Type' => $exportRun->format->contentType()]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['exportRun' => $exportRun->id]);
        }
    }

    /**
     * DELETE /api/exports/runs/{exportRun}: file and row; a run still in progress is left to finish.
     */
    public function destroy(Request $request, ExportRun $exportRun): JsonResponse
    {
        try {
            $this->assertOwned($request, $exportRun);
            if ($exportRun->status === ExportStatus::Processing) {
                return $this->fail(__('exports.still_processing'), 422);
            }

            $exportRun->deleteWithFile();

            return $this->ok();
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['exportRun' => $exportRun->id]);
        }
    }

    /**
     * DELETE /api/exports/runs/downloaded: every run of the actor already downloaded.
     */
    public function destroyDownloaded(Request $request): JsonResponse
    {
        try {
            $deleted = 0;
            foreach ($this->ownRuns($request)->whereNotNull('downloaded_at')->get() as $run) {
                $run->deleteWithFile();
                $deleted++;
            }

            return $this->ok(['deleted' => $deleted]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * @return Builder<ExportRun>
     */
    private function ownRuns(Request $request): Builder
    {
        /** @var User $actor */
        $actor = $request->user();

        return ExportRun::query()->where('user_id', $actor->id);
    }

    private function assertOwned(Request $request, ExportRun $exportRun): void
    {
        if ($exportRun->user_id !== $request->user()?->id) {
            throw (new ModelNotFoundException)->setModel(ExportRun::class, [$exportRun->id]);
        }
    }
}
