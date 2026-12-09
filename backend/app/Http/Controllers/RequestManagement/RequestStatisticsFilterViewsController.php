<?php

declare(strict_types=1);

namespace App\Http\Controllers\RequestManagement;

use App\Enums\FilterViewVisibility;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\RequestManagement\RequestStatisticsFilterViewRequest;
use App\Http\Resources\ReportFilterViewResource;
use App\Models\ReportFilterView;
use App\Models\User;
use App\RequestManagement\RequestModule;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * Saved filters of "Statistiche Gestione Richieste" (spec 0454), the
 * statistics twin of the tables' TableFilterViewController: list (own +
 * the others' visible to the actor), save, delete. Every action needs
 * `request-statistics.view`; delete is owner-only (ReportFilterViewPolicy);
 * `shared`/`users` need `table-filter-views.publish` (spec 0455).
 */
class RequestStatisticsFilterViewsController extends BaseApiController
{
    use AuthorizesRequests;

    public function index(Request $request): JsonResponse
    {
        try {
            $this->authorizeStatistics($request);

            /** @var User $actor */
            $actor = $request->user();

            // Own filters first, then the others' visible ones, each by name (D-4).
            $views = ReportFilterView::query()
                ->with(['user', 'recipients:id,name'])
                ->visibleTo($actor)
                ->orderBy('name')
                ->get()
                ->sortBy(fn (ReportFilterView $view): int => $view->user_id === $actor->id ? 0 : 1)
                ->values();

            return $this->ok(ReportFilterViewResource::collection($views));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    public function store(RequestStatisticsFilterViewRequest $request): JsonResponse
    {
        try {
            $this->authorizeStatistics($request);
            $this->authorizePublish($request->visibilityInput());

            $view = DB::transaction(function () use ($request): ReportFilterView {
                $view = ReportFilterView::query()->create([
                    'user_id' => $request->user()->id,
                    'name' => $request->nameInput(),
                    'filters' => $request->filtersInput(),
                    'visibility' => $request->visibilityInput(),
                ]);
                $view->syncRecipients($request->recipientIdsInput());

                return $view;
            });

            return $this->created(new ReportFilterViewResource($view->load(['user', 'recipients:id,name'])));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    public function destroy(Request $request, ReportFilterView $reportFilterView): JsonResponse
    {
        try {
            $this->authorizeStatistics($request);
            $this->authorize('delete', $reportFilterView);

            $reportFilterView->delete();

            return $this->noContent();
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['reportFilterView' => $reportFilterView->id]);
        }
    }

    private function authorizeStatistics(Request $request): void
    {
        Gate::forUser($request->user())->authorize(RequestModule::STATISTICS_PERMISSION);
    }

    /** Making a filter visible to other users is the only gated visibility (D-4). */
    private function authorizePublish(FilterViewVisibility $visibility): void
    {
        if ($visibility->isPublished()) {
            $this->authorize('publish', ReportFilterView::class);
        }
    }
}
