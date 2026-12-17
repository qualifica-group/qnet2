<?php

declare(strict_types=1);

namespace App\Services\TimeEntries;

use App\DataObjects\TimeEntries\DayAbsenceData;
use App\DataObjects\TimeEntries\TimeEntryControlDayData;
use App\DataObjects\TimeEntries\TimeEntryControlReportData;
use App\DataObjects\TimeEntries\TimeEntryDaySummaryData;
use App\DataObjects\TimeEntries\TimeEntryFilterData;
use App\DataObjects\TimeEntries\TimeEntryPeriod;
use App\DataObjects\TimeEntries\TimeEntryUserControlData;
use App\Models\TimeEntry;
use App\Models\TimeEntryDayNote;
use App\Models\User;
use App\Services\Absences\Calendar\PersonWorkCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The figures of the filtered report of all users (spec 0444): the same
 * filters F as the filtered export, applied to every active person. Each
 * person's days are built by `TimeEntryDayBuilder` and narrowed by its
 * `filterByActivity()`, exactly as the day list does, so targets, statuses
 * and filters never drift from the segnatempo. Batched over the whole user
 * set: a fixed number of queries whatever the number of users.
 */
final class TimeEntryActiveUsersReportBuilder
{
    private const string TIMEZONE = 'Europe/Rome';

    public function __construct(
        private readonly TimeEntryPeriodResolver $periodResolver,
        private readonly TimeEntryDayBuilder $dayBuilder,
        private readonly PersonWorkCalendar $personCalendar,
        private readonly DailyTargetResolver $targetResolver,
        private readonly TimeEntryAbsenceResolver $absenceResolver,
    ) {}

    public function build(TimeEntryFilterData $filter): TimeEntryControlReportData
    {
        // Step 1: the users and the days to check (D-2, D-3: none after today).
        $period = $this->periodResolver->resolve($filter);
        $checkedPeriod = $this->checkedPeriod($period);
        $users = $this->loadActiveUsers();
        $userIds = $users->pluck('id')->all();
        $baseTargets = $users->mapWithKeys(fn (User $user): array => [$user->id => $this->targetResolver->resolve($user->employment)])->all();
        $lastEntryDates = $this->lastEntryDates($userIds);

        if ($checkedPeriod === null) {
            return new TimeEntryControlReportData($period, null, $users->map(
                fn (User $user): TimeEntryUserControlData => $this->summarize($user, $baseTargets[$user->id], [], $lastEntryDates[$user->id] ?? null),
            )->all(), $this->isFiltered($filter));
        }

        // Step 2: calendar, absences, filtered entries and day notes of the checked days.
        $from = $checkedPeriod->dateFrom;
        $to = $checkedPeriod->dateTo;
        $nonWorking = $this->personCalendar->load($userIds, $from, $to);
        $absences = $this->absenceResolver->resolve($baseTargets, $from, $to, $nonWorking);
        $entriesByUser = $this->entriesByUser($userIds, $checkedPeriod, $filter);
        $notes = $this->dayNotes($userIds, $checkedPeriod);

        // Step 3: per person, the day list of the segnatempo narrowed by the day filters.
        $dates = $checkedPeriod->dates();

        return new TimeEntryControlReportData($period, $checkedPeriod, $users->map(
            fn (User $user): TimeEntryUserControlData => $this->summarize(
                $user,
                $baseTargets[$user->id],
                $this->dayBuilder->filterByActivity($this->dayBuilder->build(
                    $dates,
                    $entriesByUser->get($user->id, collect()),
                    $notes[$user->id] ?? [],
                    $baseTargets[$user->id],
                    $nonWorking,
                    $user->id,
                    $absences->forUser($user->id),
                ), $filter),
                $lastEntryDates[$user->id] ?? null,
            ),
        )->all(), $this->isFiltered($filter));
    }

    /**
     * The days the report covers: the filtered period up to today, or the whole period when it is all in the future.
     */
    public function reportPeriod(TimeEntryFilterData $filter): TimeEntryPeriod
    {
        $period = $this->periodResolver->resolve($filter);

        return $this->checkedPeriod($period) ?? $period;
    }

    public function activeUserCount(): int
    {
        return $this->activeUsersQuery()->count();
    }

    private function isFiltered(TimeEntryFilterData $filter): bool
    {
        return $filter->taskTypeIds !== [] || $filter->registryIds !== [] || $filter->opportunityIds !== []
            || $filter->workOrderIds !== [] || $filter->taskIds !== [] || $filter->dailyStatuses !== []
            || $filter->isActive !== null;
    }

    /**
     * Active people only: the technical users of the API clients are left out.
     *
     * @return Collection<int, User>
     */
    private function loadActiveUsers(): Collection
    {
        return $this->activeUsersQuery()
            ->with([
                'employment.primaryOperationalSite',
                'employment.reportsTo:id,name',
                'employment.jobRoles',
                'employment.businessFunctions',
            ])
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Builder<User>
     */
    private function activeUsersQuery(): Builder
    {
        return User::query()->where('is_active', true)->excludingServiceAccounts();
    }

    private function checkedPeriod(TimeEntryPeriod $period): ?TimeEntryPeriod
    {
        $today = CarbonImmutable::now(self::TIMEZONE)->format('Y-m-d');
        $checkedTo = min($period->dateTo, $today);

        return $period->dateFrom <= $checkedTo ? new TimeEntryPeriod($period->dateFrom, $checkedTo) : null;
    }

    /**
     * @param  list<int>  $userIds
     * @return Collection<int, Collection<int, TimeEntry>> keyed by user id
     */
    private function entriesByUser(array $userIds, TimeEntryPeriod $period, TimeEntryFilterData $filter): Collection
    {
        return TimeEntry::query()
            ->whereIn('user_id', $userIds)
            ->whereBetween('date', [$period->dateFrom, $period->dateTo])
            ->matchingEntryFilters($filter)
            ->get(['id', 'user_id', 'date', 'start_time', 'minutes', 'task_id', 'work_order_id'])
            ->groupBy('user_id');
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, array<string, string>> user id => date => note
     */
    private function dayNotes(array $userIds, TimeEntryPeriod $period): array
    {
        $notes = [];

        TimeEntryDayNote::query()
            ->whereIn('user_id', $userIds)
            ->whereBetween('date', [$period->dateFrom, $period->dateTo])
            ->get(['user_id', 'date', 'note'])
            ->each(function (TimeEntryDayNote $note) use (&$notes): void {
                $notes[$note->user_id][$note->date->format('Y-m-d')] = $note->note;
            });

        return $notes;
    }

    /**
     * The latest entry date of each user, whatever the period and filters:
     * spots who stopped logging altogether.
     *
     * @param  list<int>  $userIds
     * @return array<int, string>
     */
    private function lastEntryDates(array $userIds): array
    {
        return TimeEntry::query()
            ->whereIn('user_id', $userIds)
            ->groupBy('user_id')
            ->selectRaw('user_id, MAX(date) as last_date')
            ->toBase()
            ->get()
            ->mapWithKeys(static fn (object $row): array => [(int) $row->user_id => substr((string) $row->last_date, 0, 10)])
            ->all();
    }

    /**
     * @param  list<TimeEntryDaySummaryData>  $days  the person's days, already filtered
     */
    private function summarize(User $user, int $baseTargetMinutes, array $days, ?string $lastEntryDate): TimeEntryUserControlData
    {
        $workingDays = 0;
        $trackedDays = 0;
        $absenceMinutes = 0;
        $expectedMinutes = 0;
        $trackedMinutes = 0;
        $nonWorkingTrackedMinutes = 0;
        $entryCount = 0;
        $linkedEntryCount = 0;
        $daysToCheck = [];

        foreach ($days as $day) {
            $trackedMinutes += $day->totalMinutes;
            $entryCount += $day->entries->count();
            $linkedEntryCount += $day->entries->filter(static fn (TimeEntry $entry): bool => $entry->isLinkedToTaskOrWorkOrder())->count();

            if ($day->isNonWorkingDay) {
                $nonWorkingTrackedMinutes += $day->totalMinutes;

                continue;
            }

            $workingDays++;
            $trackedDays += $day->isActive ? 1 : 0;
            $absenceMinutes += $baseTargetMinutes - $day->targetMinutes;
            $expectedMinutes += $day->targetMinutes;

            if ($day->totalMinutes < $day->targetMinutes) {
                $daysToCheck[] = new TimeEntryControlDayData(
                    $day->date,
                    $day->targetMinutes,
                    $day->totalMinutes,
                    array_map(static fn (DayAbsenceData $absence): string => $absence->absenceTypeName, $day->absences),
                    $day->dayNote,
                );
            }
        }

        return new TimeEntryUserControlData(
            user: $user,
            baseTargetMinutes: $baseTargetMinutes,
            workingDays: $workingDays,
            trackedDays: $trackedDays,
            absenceMinutes: $absenceMinutes,
            expectedMinutes: $expectedMinutes,
            trackedMinutes: $trackedMinutes,
            nonWorkingTrackedMinutes: $nonWorkingTrackedMinutes,
            entryCount: $entryCount,
            linkedEntryCount: $linkedEntryCount,
            lastEntryDate: $lastEntryDate,
            daysToCheck: $daysToCheck,
        );
    }
}
