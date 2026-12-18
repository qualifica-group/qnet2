<?php

declare(strict_types=1);

namespace App\Http\Controllers\AgentSalesReport;

use App\Enums\ExportFormat;
use App\Exports\AgentSalesReport\AgentSalesReportReader;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\AgentSalesReport\ExportAgentSalesReportRequest;
use App\Http\Resources\ExportRunResource;
use App\Services\Exports\ExportRunner;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * The "Dettagli" and "Righe dettaglio" exports of the Report Vendite Agenti (spec 0365, D-9; spec 0465): xlsx
 * export runs over the offers the grid state selects. The "Sommario" is the generic `POST /api/exports/agent-sales-report`.
 */
class AgentSalesReportExportController extends BaseApiController
{
    private const string FILENAME_DATE_FORMAT = 'Ymd';

    public function __construct(
        private readonly AgentSalesReportReader $reader,
        private readonly ExportRunner $runner,
    ) {}

    public function details(ExportAgentSalesReportRequest $request): JsonResponse
    {
        try {
            return $this->start($request, 'agent-sales-report-details', 'report-vendite-dettagli');
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    public function lines(ExportAgentSalesReportRequest $request): JsonResponse
    {
        try {
            return $this->start($request, 'agent-sales-report-lines', 'report-vendite-righe');
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    private function start(ExportAgentSalesReportRequest $request, string $resource, string $filenamePrefix): JsonResponse
    {
        // Step 1: the offers of the grid state (422 above the export cap, before any run exists)
        $ids = $this->reader->selectedIds($request->gridState());

        // Step 2: freeze them in a run, written inside the request or in background
        $format = ExportFormat::Xlsx;
        $run = $this->runner->start(
            $request->user(),
            $resource,
            __("exports.labels.{$resource}"),
            $format,
            $filenamePrefix.'-'.now()->format(self::FILENAME_DATE_FORMAT).'.'.$format->extension(),
            ['ids' => $ids],
        );

        return $this->created(['export_run' => new ExportRunResource($run)]);
    }
}
