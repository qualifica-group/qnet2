<?php

namespace App\Http\Controllers\AbsenceBalances;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\AbsenceBalances\AbsenceBalanceOverviewRequest;
use App\Http\Requests\AbsenceBalances\ExportAbsenceBalanceOverviewRequest;
use App\Http\Resources\ExportRunResource;
use App\Services\Absences\Balances\AbsenceBalanceOverviewBuilder;
use App\Services\Exports\ExportRunner;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * HR overview of the balances of every person (spec 0304 D-3, D-12):
 * GET /api/absence-balances/overview (paginated) and its export run.
 */
class AbsenceBalanceOverviewController extends BaseApiController
{
    public function __construct(
        private readonly AbsenceBalanceOverviewBuilder $overview,
        private readonly ExportRunner $runner,
    ) {}

    public function index(AbsenceBalanceOverviewRequest $request): JsonResponse
    {
        try {
            $year = $request->year();
            $types = $this->overview->types();
            $page = $this->overview->people($request->filters())->paginate(
                $request->integer('per_page', AbsenceBalanceOverviewRequest::DEFAULT_PER_PAGE),
                ['users.id', 'users.name'],
                'page',
                $request->integer('page', 1),
            );

            return response()->json([
                'success' => true,
                'message' => 'OK',
                'data' => [
                    'year' => $year,
                    'types' => $types->map(static fn ($type): array => ['id' => $type->id, 'name' => $type->name, 'color' => $type->color])->all(),
                    'people' => $this->overview->rowsFor($page->getCollection(), $types, $year),
                ],
                'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            ]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/absence-balances/overview/export (spec 0465): starts the export run of the filtered overview.
     */
    public function export(ExportAbsenceBalanceOverviewRequest $request): JsonResponse
    {
        try {
            $format = $request->exportFormat();
            $year = $request->year();

            $run = $this->runner->start(
                $request->user(),
                'absence-balances',
                __('exports.labels.absence-balances'),
                $format,
                "absence-balances-{$year}.{$format->extension()}",
                ['year' => $year, 'filters' => $request->filters()],
            );

            return $this->created(['export_run' => new ExportRunResource($run)]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
