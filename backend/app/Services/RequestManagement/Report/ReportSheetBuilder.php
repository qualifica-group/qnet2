<?php

declare(strict_types=1);

namespace App\Services\RequestManagement\Report;

use App\Enums\ReportFormatColor;

/**
 * Translates a ReportBranch/ReportRow pair into the CSV's variable-width
 * shape (spec 0106 data_contract, spec 0141 D-4): the header row (translated
 * in the job's frozen locale) and each data row, both keyed on the SAME
 * `$columns` list the caller resolves once per export — the union, in
 * catalog order, of every selected branch's own configured columns
 * (RequestManagementReportGenerator). A cell of a column not configured for
 * that particular row's branch renders empty (D-3); every other numeric cell
 * renders as-is, 0 included. `Categoria`/`GA2` stay the only text cells.
 *
 * The indicator columns are NOT owned here (spec 0107 D-2-bis, point
 * 3): they live in `config('request-management-report.indicator_columns')`,
 * the same neutral source ReportBranchRowsBuilder reads — this class is
 * just one more reader, never the source of truth other layers depend on.
 *
 * fills() gives the conditional formatting colors of a row (spec 0453 D-5):
 * operator and "Non assegnato" rows only, never TOTALE or an empty cell.
 */
final class ReportSheetBuilder
{
    /** Cells before the indicator columns: Categoria, GA2. */
    private const int LEADING_CELLS = 2;

    public function __construct(private readonly ReportFormatRuleSet $formatRules) {}

    /**
     * @param  array<int, string>  $columns  the export's own resolved column set (catalog order)
     * @return array<int, string>
     */
    public function headers(array $columns): array
    {
        return array_map(
            static fn (string $key): string => __("request-management-report.headers.{$key}"),
            $this->columnOrder($columns),
        );
    }

    /**
     * @param  array<int, string>  $columns  the export's own resolved column set (catalog order)
     * @return array<int, string>
     */
    public function row(string $categoryLabel, ReportRow $row, array $columns): array
    {
        $cells = [];

        foreach ($this->columnOrder($columns) as $key) {
            $cells[] = match ($key) {
                'category' => $categoryLabel,
                'ga2' => $row->label,
                default => $row->values[$key] === null ? '' : (string) $row->values[$key], // D-3: not configured = empty
            };
        }

        return $cells;
    }

    /**
     * @param  array<int, string>  $columns  the export's own resolved column set (catalog order)
     * @return array<int, ReportFormatColor> cell index => color
     */
    public function fills(string $branchKey, ReportRow $row, array $columns): array
    {
        if ($row->isTotal) {
            return [];
        }

        $fills = [];
        foreach (array_values($columns) as $index => $key) {
            $value = $row->values[$key] ?? null;
            $color = $value === null ? null : $this->formatRules->colorFor($branchKey, $key, $value);
            if ($color !== null) {
                $fills[self::LEADING_CELLS + $index] = $color;
            }
        }

        return $fills;
    }

    /**
     * @param  array<int, string>  $columns
     * @return array<int, string>
     */
    private function columnOrder(array $columns): array
    {
        return ['category', 'ga2', ...$columns];
    }
}
