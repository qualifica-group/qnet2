<?php

declare(strict_types=1);

namespace App\Http\Controllers\RequestManagement;

use App\Enums\ExportFormat;
use App\Enums\RequestManagementReportLayout;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\RequestManagement\RequestReportRequest;
use App\Http\Resources\ExportRunResource;
use App\Models\User;
use App\RequestManagement\RequestModule;
use App\Services\Exports\ExportRunner;
use App\Services\RequestManagement\Report\ReportCategoryAvailabilityResolver;
use App\Services\RequestManagement\Report\ReportOperatorAvailabilityResolver;
use App\Services\RequestManagement\Report\ReportSiteAvailabilityResolver;
use App\Services\RequestManagement\RequestManagementScope;
use App\Support\Cache\AggregateCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * The request-management report's start endpoint and its pickers (spec 0106,
 * D-8): a bespoke controller, deliberately not ExportController (spec 0014):
 * `resource = '{module}-report'` is not a config/tables.php domain. The run
 * is started by ExportRunner and polled/downloaded from the unified
 * `/api/exports/runs` endpoints (spec 0465).
 *
 * Spec 0130: every route below carries its own RequestModule
 * (routes/api/request-management.php's own loop), resolved here via
 * RequestModule::fromRequest() — never from client input. The run's own
 * `resource` is `"{$module->value}-report"`, the
 * `'request-management-report'` literal every test asserts.
 *
 * Spec 0185: the routes exist only for a module with statistics
 * (`RequestModule::hasStatistics()`, Gestione Richieste alone), and the gate
 * is the "Statistiche Gestione Richieste" module's own
 * `RequestModule::STATISTICS_PERMISSION`.
 */
class RequestManagementReportController extends BaseApiController
{
    public function __construct(
        private readonly ReportCategoryAvailabilityResolver $availability,
        private readonly ReportOperatorAvailabilityResolver $operatorAvailability,
        private readonly ReportSiteAvailabilityResolver $siteAvailability,
        private readonly AggregateCache $cache,
        private readonly ExportRunner $runner,
    ) {}

    /**
     * GET /api/request-management/report/categories — the branches
     * available to the actor (spec 0106 rev-2, D-11/D-12).
     */
    public function categories(Request $request): JsonResponse
    {
        try {
            $module = RequestModule::fromRequest($request);
            /** @var User $actor */
            $actor = $request->user();
            Gate::forUser($actor)->authorize(RequestModule::STATISTICS_PERMISSION);

            return $this->ok(['categories' => $this->cache->remember(
                $this->availabilityKey('categories', $actor, $module),
                fn (): array => $this->availability->available($actor, $module),
                $actor,
            )]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * GET /api/request-management/report/operators — the GA2 Operatore the
     * actor may filter by (spec 0108, D-6).
     */
    public function operators(Request $request): JsonResponse
    {
        try {
            $module = RequestModule::fromRequest($request);
            /** @var User $actor */
            $actor = $request->user();
            Gate::forUser($actor)->authorize(RequestModule::STATISTICS_PERMISSION);

            return $this->ok(['operators' => $this->cache->remember(
                $this->availabilityKey('operators', $actor, $module),
                fn (): array => $this->operatorAvailability->available($actor, $module),
                $actor,
            )]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * GET /api/request-management/report/sites — the Sedi operative the
     * actor may filter by (spec 0112, D-10).
     */
    public function sites(Request $request): JsonResponse
    {
        try {
            $module = RequestModule::fromRequest($request);
            /** @var User $actor */
            $actor = $request->user();
            Gate::forUser($actor)->authorize(RequestModule::STATISTICS_PERMISSION);

            return $this->ok(['sites' => $this->cache->remember(
                $this->availabilityKey('sites', $actor, $module),
                fn (): array => $this->siteAvailability->available($actor, $module),
                $actor,
            )]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/request-management/report — start the run (always on the exports queue).
     */
    public function store(RequestReportRequest $request): JsonResponse
    {
        try {
            $module = RequestModule::fromRequest($request);
            /** @var User $actor */
            $actor = $request->user();
            Gate::forUser($actor)->authorize(RequestModule::STATISTICS_PERMISSION);

            $dateFrom = $request->dateFrom();
            $dateTo = $request->dateTo();
            /** @var array<int, string> $categoryKeys */
            $categoryKeys = (array) $request->validated('category_keys');
            $rowMode = (string) $request->validated('row_mode');
            $operatorKeys = $request->operatorKeys();
            $siteKeys = $request->siteKeys();
            $format = ExportFormat::from((string) $request->validated('format'));
            $layout = $request->layout();

            $run = $this->runner->start(
                $actor,
                $this->resource($module),
                __('exports.labels.'.$this->resource($module)),
                $format,
                $this->fileName($module, $dateFrom, $dateTo, $format, $layout),
                [
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'category_keys' => $categoryKeys,
                    'row_mode' => $rowMode,
                    // Written ONLY when the actor filtered (spec 0108 D-2): an
                    // absent key is what the kind reads as "every operator".
                    ...($operatorKeys === null ? [] : ['operator_keys' => $operatorKeys]),
                    // Same shape, same reason, for the Sede selection (spec 0112 D-4).
                    ...($siteKeys === null ? [] : ['site_keys' => $siteKeys]),
                    // Spec 0130: the module travels in the state, a worker has no route to read it from.
                    'module' => $module->value,
                    // Same optional-key shape (user request 2026-12-04): absent = per category.
                    ...($layout === RequestManagementReportLayout::Category ? [] : ['layout' => $layout->value]),
                ],
            );

            return $this->created(['export_run' => new ExportRunResource($run)]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * Cache key of a picker's options (spec 0178 D-5): per visibility scope and
     * per locale, since the labels are translated. The CSV run never reads it.
     */
    private function availabilityKey(string $picker, User $actor, RequestModule $module): string
    {
        return "rm-report-{$picker}:".RequestManagementScope::scopeFingerprint($actor, $module).':'.app()->getLocale();
    }

    /**
     * `{resource}-{from}_{to}`, or the open-bound variants of spec 0169 D-4:
     * `-from-{from}`, `-to-{to}`, and the bare resource when neither is set.
     * The per-person file adds `-by-person` after the resource.
     */
    private function fileName(RequestModule $module, ?string $dateFrom, ?string $dateTo, ExportFormat $format, RequestManagementReportLayout $layout): string
    {
        $period = match (true) {
            $dateFrom !== null && $dateTo !== null => "-{$dateFrom}_{$dateTo}",
            $dateFrom !== null => "-from-{$dateFrom}",
            $dateTo !== null => "-to-{$dateTo}",
            default => '',
        };

        $suffix = $layout === RequestManagementReportLayout::Person ? '-by-person' : '';

        return "{$this->resource($module)}{$suffix}{$period}.{$format->extension()}";
    }

    /**
     * `"{$module->value}-report"` — for RequestModule::Requests the SAME
     * `'request-management-report'` literal every existing test asserts.
     */
    private function resource(RequestModule $module): string
    {
        return "{$module->value}-report";
    }
}
