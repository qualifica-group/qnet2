<?php

declare(strict_types=1);

namespace App\Http\Controllers\TimeEntries;

use App\Enums\ExportFormat;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\TimeEntries\ExportActiveUsersTimeEntriesRequest;
use App\Http\Requests\TimeEntries\ExportFilteredTimeEntriesRequest;
use App\Http\Requests\TimeEntries\ExportMonthlyTimeEntriesRequest;
use App\Http\Resources\ExportRunResource;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\Exports\ExportRunner;
use App\Services\TimeEntries\TimeEntryExportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * The three xlsx exports of the segnatempo (spec 0122, MT-B5, AC-024/AC-025; spec 0444): each starts an export run
 * (spec 0465, D-4) answered 201 `{ export_run }`, the file is written by its `ExportKind`. Authorization is a
 * resource-level ability check (`time-entries.export`/`exportMonthly`/`exportActiveUsers`, D-8) done HERE; rule R
 * for `filtered()` runs in `TimeEntryExportService` before the run exists. Errors (403/422) fall through
 * `handleControllerException()` into the standard JSON envelope.
 *
 * @see TimeEntryExportService
 */
class TimeEntryExportController extends BaseApiController
{
    use AuthorizesRequests;

    public function __construct(
        private readonly TimeEntryExportService $service,
        private readonly ExportRunner $runner,
    ) {}

    /**
     * POST /api/time-entries/exports/filtered.
     */
    public function filtered(ExportFilteredTimeEntriesRequest $request): JsonResponse
    {
        try {
            $this->authorize('export', TimeEntry::class);

            /** @var User $actor */
            $actor = $request->user();
            $filename = $this->service->filteredFilename($request->filter(), $actor);

            return $this->start($actor, 'time-entries-filtered', $filename, $request->validated());
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/time-entries/exports/monthly.
     */
    public function monthly(ExportMonthlyTimeEntriesRequest $request): JsonResponse
    {
        try {
            $this->authorize('exportMonthly', TimeEntry::class);

            /** @var User $actor */
            $actor = $request->user();
            $filename = $this->service->monthlyFilename($request->month(), $request->year());

            return $this->start($actor, 'time-entries-monthly', $filename, $request->validated());
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/time-entries/exports/active-users (spec 0444): every active
     * user, with the filters of the dashboard except `user_id`.
     */
    public function activeUsers(ExportActiveUsersTimeEntriesRequest $request): JsonResponse
    {
        try {
            $this->authorize('exportActiveUsers', TimeEntry::class);

            /** @var User $actor */
            $actor = $request->user();
            $filename = $this->service->activeUsersFilename($request->filter());

            return $this->start($actor, 'time-entries-active-users', $filename, $request->validated());
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function start(User $actor, string $resource, string $filename, array $state): JsonResponse
    {
        $run = $this->runner->start($actor, $resource, __("exports.labels.{$resource}"), ExportFormat::Xlsx, $filename, $state);

        return $this->created(['export_run' => new ExportRunResource($run)]);
    }
}
