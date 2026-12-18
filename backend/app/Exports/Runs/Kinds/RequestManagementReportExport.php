<?php

declare(strict_types=1);

namespace App\Exports\Runs\Kinds;

use App\Enums\RequestManagementReportLayout;
use App\Enums\RequestManagementReportRowMode;
use App\Exports\Runs\ExportKind;
use App\Models\ExportRun;
use App\Models\User;
use App\RequestManagement\RequestModule;
use App\Services\RequestManagement\Report\ReportOperatorFilter;
use App\Services\RequestManagement\Report\ReportSiteFilter;
use App\Services\RequestManagement\Report\RequestManagementReportGenerator;

/**
 * The request-management report file (spec 0106, 0465 D-1), for Gestione Richieste and Gestione Iscritti
 * (`{module}-report`). Always generated in background: the aggregate has no cheap size estimate.
 *
 * The scope of the module is fail-closed on the authenticated user, and the module travels in the frozen state:
 * a worker has no route to resolve it from (spec 0130).
 */
final class RequestManagementReportExport implements ExportKind
{
    /** Unused: estimate() sends every run to the exports queue. */
    private const int SYNC_LIMIT = 0;

    public function __construct(private readonly RequestManagementReportGenerator $generator) {}

    public function estimate(ExportRun $run, User $actor): ?int
    {
        return null;
    }

    public function syncLimit(): int
    {
        return self::SYNC_LIMIT;
    }

    public function write(ExportRun $run, User $actor, string $path): int
    {
        /** @var array{date_from?: string|null, date_to?: string|null, category_keys: array<int, string>, row_mode: string, operator_keys?: array<int, string>, site_keys?: array<int, string>, module?: string, layout?: string} $state */
        $state = $run->state;

        // Optional keys: a missing one is the "every ..." default (operators, sites, module Requests, per-category layout).
        return $this->generator->generate(
            $actor,
            $state['date_from'] ?? null,
            $state['date_to'] ?? null,
            $state['category_keys'],
            RequestManagementReportRowMode::from($state['row_mode']),
            $run->format,
            $path,
            ReportOperatorFilter::fromKeysOrAll($state['operator_keys'] ?? null),
            ReportSiteFilter::fromKeysOrAll($state['site_keys'] ?? null),
            RequestModule::from($state['module'] ?? RequestModule::Requests->value),
            RequestManagementReportLayout::from($state['layout'] ?? RequestManagementReportLayout::Category->value),
        );
    }
}
