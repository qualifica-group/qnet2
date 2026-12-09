<?php

declare(strict_types=1);

namespace App\Http\Requests\RequestManagement;

use App\Enums\RequestManagementReportLayout;
use App\Enums\RequestManagementReportRowMode;
use App\Http\Requests\RequestManagement\Concerns\ValidatesReportDateRange;
use App\RequestManagement\RequestModule;
use App\Services\RequestManagement\Report\ReportBranchResolver;
use App\Services\RequestManagement\Report\ReportOperatorAvailabilityResolver;
use App\Services\RequestManagement\Report\ReportSiteAvailabilityResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates POST /api/request-management/report (spec 0106 data_contract;
 * rev-2 data_contract_delta): `date_from`/`date_to`, both optional `Y-m-d`
 * (spec 0169, ValidatesReportDateRange). `category_keys` (rev-2 D-11) and `row_mode`
 * (rev-2 D-13) are BOTH required — no server-side default, the client
 * always sends an explicit choice (AC-030/AC-031).
 *
 * `format` (user directive 2026-09-08) is allow-listed against
 * `config('exports.formats')`, the same rule line CreateExportRequest uses:
 * the choice picks an ExportWriter, so an unknown value must 422 here rather
 * than reach ExportWriterFactory.
 *
 * `category_keys.*` is validated against the reportable-category allow-list
 * (ReportBranchResolver::keys(), spec 0131; backend.md §8): an unknown key
 * 422s HERE, before it can ever reach a query — the generator matches the
 * validated keys to resolved branches, the raw string never touches SQL.
 *
 * Authorization is intentionally NOT handled here (stays in the controller:
 * the `RequestModule::STATISTICS_PERMISSION` gate, spec 0185), same
 * convention as every other FormRequest of this module
 * (AssignRequestManagerGa1Request et al.).
 *
 * Spec 0130: the operator/site allow-lists are resolved for the route's OWN
 * RequestModule (RequestModule::fromRequest($this)), so an Iscritti actor
 * validates `operator_keys`/`site_keys` against the module's own D-2/D-5
 * scope, never the Richieste one.
 */
class RequestReportRequest extends FormRequest
{
    use ValidatesReportDateRange;

    public function authorize(): bool
    {
        // Authorization handled in the controller (request-statistics.view).
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->reportDateRangeRules(),
            'category_keys' => ['required', 'array', 'min:1'],
            'category_keys.*' => ['required', 'string', Rule::in(app(ReportBranchResolver::class)->keys())],
            'row_mode' => ['required', 'string', Rule::in(array_map(
                static fn (RequestManagementReportRowMode $mode): string => $mode->value,
                RequestManagementReportRowMode::cases(),
            ))],
            'operator_keys' => ['sometimes', 'array', 'min:1'],
            // The allow-list costs a query (spec 0108 D-5), so it is resolved
            // ONLY when a selection was actually sent: an unfiltered report —
            // the default, "every operator" (D-2) — pays nothing for it.
            'operator_keys.*' => ['required', 'string', Rule::in(
                $this->has('operator_keys') ? $this->allowedOperatorKeys() : [],
            )],
            'site_keys' => ['sometimes', 'array', 'min:1'],
            // Same query-cost rule for the Sede allow-list (spec 0112 D-4):
            // resolved ONLY when a selection was actually sent — an
            // unfiltered report, "every Sede", pays nothing for it.
            'site_keys.*' => ['required', 'string', Rule::in(
                $this->has('site_keys') ? $this->allowedSiteKeys() : [],
            )],
            'format' => ['required', 'string', Rule::in(config('exports.formats'))],
            // User request 2026-12-04: optional, absent = the original per-category file.
            'layout' => ['sometimes', 'string', Rule::enum(RequestManagementReportLayout::class)],
        ];
    }

    /** The file's layout; the per-category one when the field was not sent. */
    public function layout(): RequestManagementReportLayout
    {
        return RequestManagementReportLayout::from((string) ($this->validated('layout') ?? RequestManagementReportLayout::Category->value));
    }

    /**
     * The GA2 selection, or NULL when the field was not sent at all — which
     * means EVERY operator (spec 0108, D-2), never "none". Kept as strings
     * because "unassigned" is one of the legal values (D-3).
     *
     * @return array<int, string>|null
     */
    public function operatorKeys(): ?array
    {
        $keys = $this->validated('operator_keys');

        return $keys === null ? null : array_values(array_map(strval(...), (array) $keys));
    }

    /**
     * The Sede selection, or NULL when the field was not sent at all — which
     * means EVERY Sede (spec 0112, D-4), never "none".
     *
     * @return array<int, string>|null
     */
    public function siteKeys(): ?array
    {
        $keys = $this->validated('site_keys');

        return $keys === null ? null : array_values(array_map(strval(...), (array) $keys));
    }

    /**
     * @return array<int, string>
     */
    private function allowedOperatorKeys(): array
    {
        return array_column(
            app(ReportOperatorAvailabilityResolver::class)->available($this->user(), RequestModule::fromRequest($this)),
            'key',
        );
    }

    /**
     * @return array<int, string>
     */
    private function allowedSiteKeys(): array
    {
        return array_column(
            app(ReportSiteAvailabilityResolver::class)->available($this->user(), RequestModule::fromRequest($this)),
            'key',
        );
    }
}
