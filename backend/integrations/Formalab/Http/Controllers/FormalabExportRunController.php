<?php

declare(strict_types=1);

namespace Integrations\Formalab\Http\Controllers;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Resources\ExportRunResource;
use App\Models\ExportRun;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Integrations\Formalab\Exports\Runs\FormalabExportRuns;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Status and download of a Formalab workbook generated in the background (learners' statements,
 * course summary). Only the user who started it, with the permissions the file needs.
 */
class FormalabExportRunController extends BaseApiController
{
    public function __construct(private readonly FormalabExportRuns $runs) {}

    /**
     * GET /api/integrations/formalab/work-orders/exports/{exportRun}.
     */
    public function show(Request $request, ExportRun $exportRun): JsonResponse
    {
        try {
            $this->authorizeRun($request, $exportRun);

            return $this->ok(['export_run' => new ExportRunResource($exportRun)]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['exportRun' => $exportRun->id]);
        }
    }

    /**
     * GET /api/integrations/formalab/work-orders/exports/{exportRun}/download.
     */
    public function download(Request $request, ExportRun $exportRun): StreamedResponse|JsonResponse
    {
        try {
            $this->authorizeRun($request, $exportRun);
            $this->runs->assertHasFile($exportRun);

            return Storage::disk((string) config('exports.disk'))->download(
                (string) $exportRun->file_path,
                $exportRun->original_filename,
                ['Content-Type' => $exportRun->format->contentType()],
            );
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['exportRun' => $exportRun->id]);
        }
    }

    /** Both workbooks carry the commesse costs: `export` and `viewCosts`, as when they were started. */
    private function authorizeRun(Request $request, ExportRun $exportRun): void
    {
        /** @var User $actor */
        $actor = $request->user();
        Gate::forUser($actor)->authorize('export', WorkOrder::class);
        abort_unless($actor->can('work-orders.viewCosts'), 403);
        $this->runs->assertOwned($exportRun, $actor);
    }
}
