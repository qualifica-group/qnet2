<?php

declare(strict_types=1);

namespace App\Services\RequestManagement\Report;

use App\Enums\ReportFormatColor;

/**
 * The "per persona" report file (user request 2026-12-04), the file twin of
 * the statistics page's "Per persona" view: ONE row per GA2 and, for every
 * selected branch, one column per indicator configured for it, headed
 * "{category} - {column}", a subcategory preceded by its parents ("APL -
 * Orientamento specialistico - N. Telefonate Effettuate"). It only reshapes the rows ReportBranchRowsBuilder
 * already computed for the category layout, so every cell is the number the
 * category file prints for the same branch, operator and column.
 *
 * Rows: the named operators by name, then "Non assegnato", then TOTALE — each
 * only when `row_mode` emitted it. An operator with no row in a branch has no
 * requests there: its cells for that branch read 0, as on the page.
 *
 * `fills` carries the conditional formatting colors (spec 0453 D-5) of the
 * operator and "Non assegnato" rows; TOTALE is never colored.
 */
final class ReportPersonSheetBuilder
{
    private const string TOTAL_KEY = 'total';

    private const string UNASSIGNED_KEY = 'unassigned';

    public function __construct(private readonly ReportFormatRuleSet $formatRules) {}

    /**
     * @param  array<int, array{branch: ReportBranch, rows: array<int, ReportRow>}>  $branchRows
     * @return array{headers: array<int, string>, rows: array<int, array<int, string>>, fills: array<int, array<int, ReportFormatColor>>}
     */
    public function build(array $branchRows): array
    {
        // Step 1: the columns, branch by branch, each in catalog order.
        $columns = $this->columns($branchRows);

        // Step 2: one line per person, merged across branches.
        $people = $this->people($branchRows);

        // Step 3: the cells, 0 where the person has no row in that branch.
        return [
            'headers' => [__('request-management-report.headers.ga2'), ...array_map(static fn (array $column): string => $column['header'], array_values($columns))],
            'rows' => array_map(
                static fn (array $person): array => [
                    $person['label'],
                    ...array_map(static fn (string $id): string => (string) ($person['values'][$id] ?? 0), array_keys($columns)),
                ],
                $people,
            ),
            // Step 4: the conditional formatting of every person but TOTALE.
            'fills' => array_map(fn (array $person): array => $this->fills($person, $columns), $people),
        ];
    }

    /**
     * @param  array{label: string, total: bool, values: array<string, int>}  $person
     * @param  array<string, array{branch: string, indicator: string, header: string}>  $columns
     * @return array<int, ReportFormatColor> cell index => color
     */
    private function fills(array $person, array $columns): array
    {
        if ($person['total']) {
            return [];
        }

        $fills = [];
        foreach (array_keys($columns) as $index => $id) {
            $color = $this->formatRules->colorFor($columns[$id]['branch'], $columns[$id]['indicator'], $person['values'][$id] ?? 0);
            if ($color !== null) {
                $fills[$index + 1] = $color; // the GA2 cell comes first
            }
        }

        return $fills;
    }

    /**
     * Column id ("{branch}:{indicator}") => its branch, indicator and
     * translated header, for every indicator configured for its branch
     * (spec 0141 D-3).
     *
     * @param  array<int, array{branch: ReportBranch, rows: array<int, ReportRow>}>  $branchRows
     * @return array<string, array{branch: string, indicator: string, header: string}>
     */
    private function columns(array $branchRows): array
    {
        $columns = [];

        foreach ($branchRows as $branchRow) {
            $branch = $branchRow['branch'];

            foreach ((array) config('request-management-report.indicator_columns') as $indicator) {
                $categoryIds = $branch->categoryIdsFor($indicator);

                if ($categoryIds !== null && $categoryIds !== []) {
                    $columns[$this->columnId($branch, $indicator)] = [
                        'branch' => $branch->key,
                        'indicator' => $indicator,
                        'header' => $branch->pathLabel.' - '.__("request-management-report.headers.{$indicator}"),
                    ];
                }
            }
        }

        return $columns;
    }

    /**
     * @param  array<int, array{branch: ReportBranch, rows: array<int, ReportRow>}>  $branchRows
     * @return array<int, array{label: string, total: bool, values: array<string, int>}>
     */
    private function people(array $branchRows): array
    {
        $people = [];

        foreach ($branchRows as $branchRow) {
            foreach ($branchRow['rows'] as $row) {
                $key = $this->personKey($row);
                $people[$key] ??= ['label' => $row->label, 'total' => $row->isTotal, 'values' => []];

                foreach ($row->values as $indicator => $value) {
                    if ($value !== null) {
                        $people[$key]['values'][$this->columnId($branchRow['branch'], $indicator)] = $value;
                    }
                }
            }
        }

        return $this->ordered($people);
    }

    /**
     * Named operators by name (then id, for two people with the same name),
     * "Non assegnato" after them, TOTALE last.
     *
     * @param  array<string, array{label: string, total: bool, values: array<string, int>}>  $people
     * @return array<int, array{label: string, total: bool, values: array<string, int>}>
     */
    private function ordered(array $people): array
    {
        $named = array_filter($people, static fn (string $key): bool => $key !== self::UNASSIGNED_KEY && $key !== self::TOTAL_KEY, ARRAY_FILTER_USE_KEY);
        uksort($named, static fn (string $a, string $b): int => strcmp(mb_strtolower($named[$a]['label']), mb_strtolower($named[$b]['label'])) ?: strnatcmp($a, $b));

        return array_values([
            ...$named,
            ...array_filter([self::UNASSIGNED_KEY => $people[self::UNASSIGNED_KEY] ?? null, self::TOTAL_KEY => $people[self::TOTAL_KEY] ?? null]),
        ]);
    }

    private function personKey(ReportRow $row): string
    {
        return match (true) {
            $row->isTotal => self::TOTAL_KEY,
            $row->operatorId === null => self::UNASSIGNED_KEY,
            default => "operator:{$row->operatorId}",
        };
    }

    private function columnId(ReportBranch $branch, string $indicator): string
    {
        return "{$branch->key}:{$indicator}";
    }
}
