<?php

declare(strict_types=1);

namespace Integrations\Formalab\Http\Controllers;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Integrations\Formalab\Exports\LearnerStatementsBulkExporter;
use Integrations\Formalab\Http\Requests\LearnerStatementsBulkRequest;
use Integrations\Formalab\Services\LearnerStatement\StatementSelection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * "Prospetto contabilità discenti" of the commesse selected in the Commesse
 * grid (spec 0460): which of them have a prospetto, and the legacy workbook
 * (Riepilogo plus one sheet per commessa). Authorization in the FormRequest.
 */
class LearnerStatementsExportController extends BaseApiController
{
    private const string XLSX_CONTENT_TYPE = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    private const string FILENAME_PREFIX = 'prospetto_contabile_discenti_';

    private const string FILENAME_DATE_FORMAT = 'Y-m-d_His';

    public function __construct(
        private readonly StatementSelection $selection,
        private readonly LearnerStatementsBulkExporter $exporter,
    ) {}

    /**
     * POST /api/integrations/formalab/work-orders/learner-statements/eligible.
     */
    public function eligible(LearnerStatementsBulkRequest $request): JsonResponse
    {
        try {
            return $this->ok(['work_order_ids' => $this->selection->eligibleIds($request->ids(), $this->actor($request))]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/integrations/formalab/work-orders/learner-statements/export.
     */
    public function export(LearnerStatementsBulkRequest $request): BinaryFileResponse|JsonResponse
    {
        try {
            // Step 1: the selected commesse the user may see; at least one must have a prospetto
            $workOrders = $this->selection->visible($request->ids(), $this->actor($request));
            if (! $workOrders->contains(fn (WorkOrder $workOrder): bool => $this->selection->hasStatement($workOrder))) {
                return $this->fail(__('formalab::messages.learner_statements.none_eligible'), 422);
            }

            // Step 2: the workbook; the selection has no cap and each commessa may read its class
            // from Formalab, so a large one can outlast PHP's max_execution_time
            set_time_limit(0);
            $path = (string) tempnam(sys_get_temp_dir(), 'learner-statements-');
            $this->exporter->write($workOrders, $path);

            // Step 3: download, then delete the temporary file
            $filename = self::FILENAME_PREFIX.now()->format(self::FILENAME_DATE_FORMAT).'.xlsx';

            return response()->download($path, $filename, ['Content-Type' => self::XLSX_CONTENT_TYPE])->deleteFileAfterSend();
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    private function actor(LearnerStatementsBulkRequest $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
