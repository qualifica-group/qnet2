<?php

declare(strict_types=1);

namespace App\Services\RequestManagement\Report;

use App\Enums\RequestManagementReportRowMode;
use App\Models\User;
use App\RequestManagement\RequestModule;
use Illuminate\Support\Collection;

/**
 * Assembles one branch's rows (spec 0106): TOTAL first (unless $rowMode
 * excludes it), then a row per named GA2 sorted by `users.name` (AC-006),
 * then "Non assegnato" last if any request in scope has no operator
 * (AC-007) — "Non assegnato" IS a GA2 row (D-13), so it follows the same
 * $rowMode gate as the named operators.
 *
 * $rowMode (spec 0106 rev-2, D-13) only decides WHICH already-computed rows
 * are emitted — it never changes a value (AC-032): `total_only` keeps just
 * the TOTALE row, `operators_only` drops TOTALE (and, naturally, returns NO
 * rows at all for a branch with neither a named operator nor an unassigned
 * request — AC-034), `all` keeps every row.
 *
 * Every column of `config('request-management-report.indicator_columns')`
 * is always present (as a KEY) in the emitted values (spec 0141 D-3,
 * supersedes rev-2 D-15): a column not configured for the branch is null
 * (NOT calculated, empty cell), a configured STUB column
 * (aule_gestione/aule_partenza — never implemented in
 * ReportIndicatorRegistry) is 0 same as before, and a configured REAL column
 * is the computed value.
 * That config key is the neutral source both this (calculation) class and
 * ReportSheetBuilder (formatting) read from — this class never depends on the
 * formatting one for it (spec 0107 D-2-bis, point 3).
 *
 * $operators (spec 0108, D-1) and $sites (spec 0112, D-1) are handed straight
 * down to the indicators and never inspected here: they restrict WHAT IS
 * COMPUTED, upstream in ReportBranchQuery, so the operator rows this class
 * ends up emitting are simply the ones the (already narrowed) breakdown still
 * contains — no row is filtered out after the fact. That is also why a Sede
 * filter can make the "Non assegnato" row disappear (0112 AC-006) without a
 * single line here knowing about it.
 *
 * Spec 0130: $module (defaulting to RequestModule::Requests) is handed down
 * the same way — it restricts WHAT IS COMPUTED via ReportBranchQuery's own
 * D-2 status filter, never inspected here.
 */
final class ReportBranchRowsBuilder
{
    public function __construct(private readonly ReportIndicatorRegistry $indicators) {}

    /**
     * @return array<int, ReportRow>
     */
    public function build(ReportBranch $branch, ?User $actor, ReportDateRange $range, RequestManagementReportRowMode $rowMode, ReportOperatorFilter $operators, ?ReportSiteFilter $sites = null, RequestModule $module = RequestModule::Requests): array
    {
        // Step 1: compute every REAL (non-stub) applicable indicator once for the whole branch.
        $results = $this->computeIndicators($branch, $actor, $range, $operators, $sites, $module);

        // Step 2: the GA2 breakdown to emit — union of operator ids across every computed indicator.
        $operatorIds = $this->operatorIds($results);
        $namedOperators = $this->namedOperatorsSorted($operatorIds);
        $hasUnassigned = in_array(null, $operatorIds, true);

        // Step 3: TOTALE row, then one row per named operator, then "Non assegnato" last — each gated by $rowMode.
        $rows = [];

        if ($rowMode !== RequestManagementReportRowMode::OperatorsOnly) {
            $rows[] = $this->row(__('request-management-report.labels.total'), null, isTotal: true, branch: $branch, results: $results);
        }

        if ($rowMode !== RequestManagementReportRowMode::TotalOnly) {
            foreach ($namedOperators as $operator) {
                $rows[] = $this->row($operator->name, $operator->id, isTotal: false, branch: $branch, results: $results);
            }

            if ($hasUnassigned) {
                $rows[] = $this->row(__('request-management-report.labels.unassigned'), null, isTotal: false, branch: $branch, results: $results);
            }
        }

        return $rows;
    }

    /**
     * @return array<string, IndicatorResult>
     */
    private function computeIndicators(ReportBranch $branch, ?User $actor, ReportDateRange $range, ReportOperatorFilter $operators, ?ReportSiteFilter $sites, RequestModule $module): array
    {
        $results = [];
        $computed = [];

        foreach ((array) config('request-management-report.indicator_columns') as $column) {
            $indicator = $this->indicators->resolve($column);
            // A column not active for this branch is never computed: its
            // cell stays 0 (user directive 2026-09-18).
            $categoryIds = $branch->categoryIdsFor($column);

            if ($indicator !== null && $categoryIds !== null && $categoryIds !== []) {
                // Columns sharing one formula (associati/trattative_concluse/
                // invio_presa_in_carico) on the same ids are computed once.
                $key = spl_object_id($indicator).':'.implode(',', $categoryIds);
                $results[$column] = $computed[$key] ??= $indicator->compute($categoryIds, $actor, $range, $operators, $sites, $module);
            }
        }

        return $results;
    }

    /**
     * @param  array<string, IndicatorResult>  $results
     * @return array<int, int|null>
     */
    private function operatorIds(array $results): array
    {
        $ids = [];

        foreach ($results as $result) {
            $ids = array_merge($ids, $result->operatorIds());
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  array<int, int|null>  $operatorIds
     * @return Collection<int, User>
     */
    private function namedOperatorsSorted(array $operatorIds): Collection
    {
        $ids = array_values(array_filter($operatorIds, static fn (?int $id): bool => $id !== null));

        return User::query()->whereIn('id', $ids)->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @param  array<string, IndicatorResult>  $results
     */
    private function row(string $label, ?int $operatorId, bool $isTotal, ReportBranch $branch, array $results): ReportRow
    {
        $values = [];
        $breakdowns = [];

        foreach ((array) config('request-management-report.indicator_columns') as $column) {
            $categoryIds = $branch->categoryIdsFor($column);

            if ($categoryIds === null || $categoryIds === []) {
                $values[$column] = null; // not configured for this branch (D-3)

                continue;
            }

            if (! isset($results[$column])) {
                $values[$column] = 0; // configured stub column, same as before

                continue;
            }

            $values[$column] = $isTotal ? $results[$column]->total : $results[$column]->valueFor($operatorId);

            $breakdown = $results[$column]->statusBreakdown($operatorId, all: $isTotal);
            if ($breakdown !== null) {
                $breakdowns[$column] = $breakdown;
            }
        }

        return new ReportRow($label, $values, $breakdowns, $operatorId, $isTotal);
    }
}
