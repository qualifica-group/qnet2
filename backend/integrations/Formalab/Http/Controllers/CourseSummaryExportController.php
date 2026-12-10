<?php

declare(strict_types=1);

namespace Integrations\Formalab\Http\Controllers;

use App\Http\Controllers\Abstract\BaseApiController;
use Illuminate\Http\JsonResponse;
use Integrations\Formalab\Exports\CourseSummary\CourseSummaryReader;
use Integrations\Formalab\Exports\CourseSummary\CourseSummaryWriter;
use Integrations\Formalab\Http\Requests\CourseSummaryExportRequest;
use Integrations\Formalab\Services\CategoryFieldMapResolver;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * "Riepilogo corsi formazione" (spec 0456): synchronous xlsx over the commesse
 * the Commesse grid state selects, from a training category page only.
 * Authorization in the FormRequest.
 */
class CourseSummaryExportController extends BaseApiController
{
    private const string XLSX_CONTENT_TYPE = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    private const string FILENAME_DATE_FORMAT = 'Y-m-d_His';

    public function __construct(
        private readonly CourseSummaryReader $reader,
        private readonly CourseSummaryWriter $writer,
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
    public function export(CourseSummaryExportRequest $request): BinaryFileResponse|JsonResponse
    {
        try {
            // Step 1: the commesse of the grid (422 above the export cap, before any file exists)
            $ids = $this->reader->selectedIds($request->gridState());

            // Step 2: costs per product, then the file
            $costs = $this->reader->costs($ids);
            $path = (string) tempnam(sys_get_temp_dir(), 'course-summary-');
            $this->writer->write($path, $costs['products'], $costs['costs'], $this->reader->rows($ids));

            // Step 3: download, then delete the temporary file
            $filename = __('formalab::messages.course_summary.filename').' '.now()->format(self::FILENAME_DATE_FORMAT).'.xlsx';

            return response()->download($path, $filename, ['Content-Type' => self::XLSX_CONTENT_TYPE])->deleteFileAfterSend();
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
