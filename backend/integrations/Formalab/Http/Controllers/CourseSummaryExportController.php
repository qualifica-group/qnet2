<?php

declare(strict_types=1);

namespace Integrations\Formalab\Http\Controllers;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Resources\ExportRunResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Integrations\Formalab\Exports\CourseSummary\CourseSummaryReader;
use Integrations\Formalab\Exports\Runs\FormalabExport;
use Integrations\Formalab\Exports\Runs\FormalabExportRuns;
use Integrations\Formalab\Http\Requests\CourseSummaryExportRequest;
use Integrations\Formalab\Services\CategoryFieldMapResolver;
use Throwable;

/**
 * "Riepilogo corsi formazione" (spec 0456): xlsx over the commesse the Commesse
 * grid state selects, from a training category page only, written in the
 * background (FormalabExportRuns). Authorization in the FormRequest.
 */
class CourseSummaryExportController extends BaseApiController
{
    private const string FILENAME_DATE_FORMAT = 'Y-m-d_His';

    public function __construct(
        private readonly CourseSummaryReader $reader,
        private readonly FormalabExportRuns $runs,
        private readonly CategoryFieldMapResolver $categories,
    ) {}

    /**
     * GET /api/integrations/formalab/work-orders/course-summary/categories: the parent
     * categories whose page offers the summary (D-8). Category ids only, for any signed-in user.
     */
    public function categories(): JsonResponse
    {
        try {
            return $this->ok(['root_ids' => $this->categories->enabledRootIds()]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/integrations/formalab/work-orders/course-summary/export.
     */
    public function export(CourseSummaryExportRequest $request): JsonResponse
    {
        try {
            // Step 1: the commesse of the grid (422 above the export cap, before any run exists)
            $ids = $this->reader->selectedIds($request->gridState());

            // Step 2: the workbook is written in the background, the client polls the run
            $filename = __('formalab::messages.course_summary.filename').' '.now()->format(self::FILENAME_DATE_FORMAT).'.xlsx';
            /** @var User $actor */
            $actor = $request->user();
            $run = $this->runs->start(FormalabExport::CourseSummary, $actor, $ids, $filename);

            return $this->created(['export_run' => new ExportRunResource($run)]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
