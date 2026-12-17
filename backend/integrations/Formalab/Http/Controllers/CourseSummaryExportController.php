<?php

declare(strict_types=1);

namespace Integrations\Formalab\Http\Controllers;

use App\Enums\ExportFormat;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Resources\ExportRunResource;
use App\Models\User;
use App\Services\Exports\ExportRunner;
use Illuminate\Http\JsonResponse;
use Integrations\Formalab\Exports\CourseSummary\CourseSummaryReader;
use Integrations\Formalab\Http\Requests\CourseSummaryExportRequest;
use Integrations\Formalab\Services\CategoryFieldMapResolver;
use Throwable;

/**
 * "Riepilogo corsi formazione" (spec 0456): xlsx over the commesse the Commesse
 * grid state selects, from a training category page only, started through
 * ExportRunner (spec 0465). Authorization in the FormRequest.
 */
class CourseSummaryExportController extends BaseApiController
{
    private const string RESOURCE = 'formalab-course-summary';

    private const string FILENAME_DATE_FORMAT = 'Y-m-d_His';

    public function __construct(
        private readonly CourseSummaryReader $reader,
        private readonly ExportRunner $runner,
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

            // Step 2: the workbook is written inside the request or in the background, by the commesse count
            $filename = __('formalab::messages.course_summary.filename').' '.now()->format(self::FILENAME_DATE_FORMAT).'.xlsx';
            /** @var User $actor */
            $actor = $request->user();
            $run = $this->runner->start(
                $actor,
                self::RESOURCE,
                __('exports.labels.'.self::RESOURCE),
                ExportFormat::Xlsx,
                $filename,
                ['work_order_ids' => $ids],
            );

            return $this->created(['export_run' => new ExportRunResource($run)]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
