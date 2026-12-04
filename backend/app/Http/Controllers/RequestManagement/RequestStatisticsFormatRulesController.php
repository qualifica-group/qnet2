<?php

declare(strict_types=1);

namespace App\Http\Controllers\RequestManagement;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\RequestManagement\UpdateRequestStatisticsFormatRulesRequest;
use App\RequestManagement\RequestModule;
use App\Services\RequestManagement\Report\ReportFormatRuleCatalog;
use App\Services\RequestManagement\Report\ReportFormatRuleSet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * GET/PUT /api/request-management/report/format-rules (spec 0453): the
 * conditional formatting rules of the statistics. Reading needs
 * `request-statistics.view` (every page user sees the colors), saving
 * `request-statistics.update`.
 *
 * The services come in per call, not through the constructor: the rule set
 * keeps what it read, and a controller instance can outlive one request.
 */
class RequestStatisticsFormatRulesController extends BaseApiController
{
    public function show(Request $request, ReportFormatRuleCatalog $catalog): JsonResponse
    {
        try {
            Gate::forUser($request->user())->authorize(RequestModule::STATISTICS_PERMISSION);

            return $this->ok($catalog->build());
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    public function update(UpdateRequestStatisticsFormatRulesRequest $request, ReportFormatRuleCatalog $catalog, ReportFormatRuleSet $rules): JsonResponse
    {
        try {
            Gate::forUser($request->user())->authorize(RequestModule::STATISTICS_CONFIGURE_PERMISSION);

            /** @var array<int, array{column_key: string, operator: string, value: int, value_to?: int|null, color: string, category_keys: array<int, string>}> $validated */
            $validated = $request->safe()->only(['rules'])['rules'];
            $rules->replace($validated);

            return $this->ok($catalog->build());
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
