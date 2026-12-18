<?php

namespace App\Http\Controllers\ChartOfAccounts;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\ChartOfAccounts\ExportChartOfAccountsRequest;
use App\Http\Resources\ExportRunResource;
use App\Models\User;
use App\Services\Exports\ExportRunner;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * POST /api/chart-of-accounts/export (spec 0349, D-1; spec 0465): starts the export run of the whole chart in the
 * import layout.
 */
class ChartOfAccountsExportController extends BaseApiController
{
    public function __construct(private readonly ExportRunner $runner) {}

    public function __invoke(ExportChartOfAccountsRequest $request): JsonResponse
    {
        try {
            /** @var User $actor */
            $actor = $request->user();
            $format = $request->exportFormat();

            $run = $this->runner->start(
                $actor,
                'chart-of-accounts',
                __('exports.labels.chart-of-accounts'),
                $format,
                'chart-of-accounts-'.now()->toDateString().".{$format->extension()}",
                [],
            );

            return $this->created(['export_run' => new ExportRunResource($run)]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
