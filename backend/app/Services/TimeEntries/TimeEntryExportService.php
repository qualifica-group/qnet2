<?php

declare(strict_types=1);

namespace App\Services\TimeEntries;

use App\DataObjects\TimeEntries\TimeEntryDaySummaryData;
use App\DataObjects\TimeEntries\TimeEntryFilterData;
use App\Exports\TimeEntries\ActiveUsersTimeEntrySheetWriter;
use App\Exports\TimeEntries\FilteredTimeEntrySheetWriter;
use App\Exports\TimeEntries\MonthlyTimeEntrySheetWriter;
use App\Exports\TimeEntries\TimeEntryExportFormatter;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Orchestrates the xlsx exports (spec 0122, data_contract, MT-B5,
 * AC-024/AC-025; spec 0444 for the filtered report of all users of the active users): builds the `Spreadsheet`
 * and tells, from the filters alone, its filename and how many rows it will hold (spec 0465: the controller
 * starts an export run, the time entries kinds write the file).
 *
 * `filtered()` reuses MT-B3's day-set foundation — the SAME rule R, period
 * resolution and entry/day filters the dashboard list applies (D-3 b:
 * "l'export filtrato applica TUTTI i filtri") — rather than re-querying
 * `time_entries` a second, possibly diverging, way.
 */
final class TimeEntryExportService
{
    public function __construct(
        private readonly TimeEntryDaySetBuilder $daySetBuilder,
        private readonly TimeEntryDayBuilder $dayBuilder,
        private readonly FilteredTimeEntrySheetWriter $filteredWriter,
        private readonly MonthlyTimeEntrySheetWriter $monthlyWriter,
        private readonly TimeEntryExportFormatter $formatter,
        private readonly TimeEntryActiveUsersReportBuilder $activeUsersReport,
        private readonly ActiveUsersTimeEntrySheetWriter $activeUsersWriter,
        private readonly TimeEntryReadAuthorizer $authorizer,
        private readonly TimeEntryPeriodResolver $periodResolver,
    ) {}

    /**
     * Rule R runs here too: a reader without access to the selected user is refused before any run exists.
     */
    public function filteredFilename(TimeEntryFilterData $filter, User $actor): string
    {
        $this->authorizer->resolveSelectedUser($filter->userId, $actor);
        $period = $this->periodResolver->resolve($filter);

        return "segnatempo_{$period->dateFrom}_{$period->dateTo}.xlsx";
    }

    /**
     * The entries of the period, before the day-level filters (an upper bound of the sheet rows).
     */
    public function filteredRows(TimeEntryFilterData $filter, User $actor): int
    {
        $selectedUser = $this->authorizer->resolveSelectedUser($filter->userId, $actor);
        $period = $this->periodResolver->resolve($filter);

        return TimeEntry::query()
            ->where('user_id', $selectedUser->id)
            ->whereBetween('date', [$period->dateFrom, $period->dateTo])
            ->matchingEntryFilters($filter)
            ->count();
    }

    public function monthlyFilename(int $month, int $year): string
    {
        return sprintf('report_segnatempo_%04d%02d.xlsx', $year, $month);
    }

    /**
     * @param  list<int>  $userIds
     */
    public function monthlyRows(int $month, int $year, array $userIds): int
    {
        return $this->monthlyQuery($month, $year, $userIds)->count();
    }

    /**
     * The filename carries the last checked day (spec 0444, D-3: future days excluded).
     */
    public function activeUsersFilename(TimeEntryFilterData $filter): string
    {
        $period = $this->activeUsersReport->reportPeriod($filter);

        return "report_filtrato_tutti_utenti_{$period->dateFrom}_{$period->dateTo}.xlsx";
    }

    /**
     * One row per active person and checked day at most.
     */
    public function activeUsersRows(TimeEntryFilterData $filter): int
    {
        return $this->activeUsersReport->activeUserCount() * count($this->activeUsersReport->reportPeriod($filter)->dates());
    }

    /**
     * @return array{spreadsheet: Spreadsheet, rows: int}
     */
    public function filtered(TimeEntryFilterData $filter, User $actor): array
    {
        // Step 1: rule R + period + entry-level F (TimeEntryDaySetBuilder),
        // then the day-level is_active/daily_statuses filter — identical to
        // TimeEntryListService::handle(), minus sort/pagination.
        $set = $this->daySetBuilder->build($filter, $actor);
        $days = $this->dayBuilder->filterByActivity($set->days, $filter);

        // Step 2: flatten to one row per segnatempo — already date/
        // start_time ordered (days ascending, entries per day start_time
        // asc/null last).
        $entries = collect($days)
            ->flatMap(fn (TimeEntryDaySummaryData $day): Collection => $day->entries)
            ->values();

        $spreadsheet = new Spreadsheet;
        $this->filteredWriter->write($spreadsheet, $set->selectedUser, $this->formatter->periodLabel($set->period), $entries);

        return ['spreadsheet' => $spreadsheet, 'rows' => $entries->count()];
    }

    /**
     * @param  list<int>  $userIds
     * @return array{spreadsheet: Spreadsheet, rows: int}
     */
    public function monthly(int $month, int $year, array $userIds): array
    {
        $entries = $this->monthlyQuery($month, $year, $userIds)
            ->with(TimeEntryService::DETAIL_RELATIONS)
            ->orderBy('date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $spreadsheet = new Spreadsheet;
        $this->monthlyWriter->write($spreadsheet, $entries->groupBy('user_id'), $month, $year);

        return ['spreadsheet' => $spreadsheet, 'rows' => $entries->count()];
    }

    /**
     * Spec 0444: every active user, with the filters of the dashboard.
     *
     * @return array{spreadsheet: Spreadsheet, rows: int}
     */
    public function activeUsers(TimeEntryFilterData $filter): array
    {
        $report = $this->activeUsersReport->build($filter);

        $spreadsheet = new Spreadsheet;
        $this->activeUsersWriter->write($spreadsheet, $report);

        return ['spreadsheet' => $spreadsheet, 'rows' => count($report->users)];
    }

    /**
     * @param  list<int>  $userIds
     * @return Builder<TimeEntry>
     */
    private function monthlyQuery(int $month, int $year, array $userIds): Builder
    {
        $start = CarbonImmutable::create($year, $month, 1)->startOfMonth();
        $end = $start->endOfMonth();

        return TimeEntry::query()
            ->whereBetween('date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->when($userIds !== [], fn ($query) => $query->whereIn('user_id', $userIds));
    }
}
