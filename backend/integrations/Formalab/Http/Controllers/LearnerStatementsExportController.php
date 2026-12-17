<?php

declare(strict_types=1);

namespace Integrations\Formalab\Http\Controllers;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Resources\ExportRunResource;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Integrations\Formalab\Exports\Runs\FormalabExport;
use Integrations\Formalab\Exports\Runs\FormalabExportRuns;
use Integrations\Formalab\Http\Requests\LearnerStatementsBulkRequest;
use Integrations\Formalab\Services\LearnerStatement\StatementSelection;
use Throwable;

/**
 * "Prospetto contabilità discenti" of the commesse selected in the Commesse
 * grid (spec 0460): which of them have a prospetto, and the legacy workbook
 * (Riepilogo plus one sheet per commessa), written in the background (FormalabExportRuns).
 * Authorization in the FormRequest.
 */
class LearnerStatementsExportController extends BaseApiController
{
    private const string FILENAME_PREFIX = 'prospetto_contabile_discenti_';

    private const string FILENAME_DATE_FORMAT = 'Y-m-d_His';

    public function __construct(
        private readonly StatementSelection $selection,
        private readonly FormalabExportRuns $runs,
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
    public function export(LearnerStatementsBulkRequest $request): JsonResponse
    {
        try {
            // Step 1: the selected commesse the user may see; at least one must have a prospetto
            $actor = $this->actor($request);
            $workOrders = $this->selection->visible($request->ids(), $actor);
            if (! $workOrders->contains(fn (WorkOrder $workOrder): bool => $this->selection->hasStatement($workOrder))) {
                return $this->fail(__('formalab::messages.learner_statements.none_eligible'), 422);
            }

            // Step 2: the workbook is written in the background, the client polls the run
            $filename = self::FILENAME_PREFIX.now()->format(self::FILENAME_DATE_FORMAT).'.xlsx';
            $ids = $workOrders->map(static fn (WorkOrder $workOrder): int => $workOrder->id)->values()->all();
            $run = $this->runs->start(FormalabExport::LearnerStatements, $actor, $ids, $filename);

            return $this->created(['export_run' => new ExportRunResource($run)]);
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
