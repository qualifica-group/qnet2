<?php

declare(strict_types=1);

namespace App\Services\TimeEntries;

use App\DataObjects\TimeEntries\TimeEntryFilterData;
use App\DataObjects\TimeEntries\TimeEntryPeriod;
use App\DataObjects\TimeEntries\TimeEntryTeamMemberData;
use App\Models\BusinessFunction;
use App\Models\TimeEntry;
use App\Models\User;
use App\Rules\TimeEntryNote;
use App\Services\Absences\Calendar\PersonNonWorkingDays;
use App\Services\Absences\Calendar\PersonWorkCalendar;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * GET /api/time-entries/stats/team (spec 0122, D-10, AC-019/AC-020): WHO the
 * members are (a responsabile's active descendants, or every active user
 * with `viewAll`, D-8/D-10), each paired with the SAME pulse formula (D-11)
 * `TimeEntryStatsService::pulse()` applies to a single user — batched here
 * across the whole team instead, so no member triggers its own pair of
 * queries (no N+1 as the team grows). The cluster half of that formula is
 * `TimeEntryClusterCalculator`, shared verbatim with `TimeEntryStatsService`
 * so the two can never drift.
 *
 * Deliberately NOT built on `TimeEntryDaySetBuilder`: that builder
 * authorizes/queries ONE selected user at a time, which is exactly the shape
 * that would turn this endpoint into N query pairs for N members. This
 * composes the same lower-level collaborators (`TimeEntrySubordinateResolver`,
 * `TimeEntryPeriodResolver`, `PersonWorkCalendar`, `DailyTargetResolver`,
 * `TimeEntryClusterCalculator`) instead, batched over the whole member set.
 */
final class TimeEntryTeamPulseService
{
    public function __construct(
        private readonly TimeEntrySubordinateResolver $subordinates,
        private readonly TimeEntryPeriodResolver $periodResolver,
        private readonly PersonWorkCalendar $personCalendar,
        private readonly DailyTargetResolver $targetResolver,
        private readonly TimeEntryAbsenceResolver $absenceResolver,
        private readonly TimeEntryClusterCalculator $clusterCalculator,
    ) {}

    /**
     * @return array{is_full_list: bool, items: list<TimeEntryTeamMemberData>}
     */
    public function handle(TimeEntryFilterData $filter, User $actor): array
    {
        // Step 1: WHO — authorize and resolve the member set (D-8, D-10).
        [$memberIds, $isFullList] = $this->resolveMemberIds($actor);

        // Step 2: the period and, for every member, the closures that make a
        // day non-working for them (D-11: pulse runs on the member's working
        // days alone, IGNORA daily statuses/is_active; spec 0304 D-14).
        $period = $this->periodResolver->resolve($filter);
        $nonWorking = $this->personCalendar->load($memberIds, $period->dateFrom, $period->dateTo);

        // Step 3: batch-load members + their org data + their entries — a
        // FIXED number of queries regardless of how many members there are.
        $members = $this->loadMembers($memberIds);
        $entriesByUserId = $this->loadEntriesByUserId($memberIds, $period);
        $businessFunctionsByUserId = $this->loadBusinessFunctionsByUserId($memberIds);
        $absences = $this->absenceResolver->resolve(
            $members->mapWithKeys(fn (User $member): array => [$member->id => $this->targetResolver->resolve($member->employment)])->all(),
            $period->dateFrom,
            $period->dateTo,
            $nonWorking,
        );

        // Step 4: one TimeEntryTeamMemberData per member, pure in-memory
        // math off the batches above.
        $items = $members
            ->map(fn (User $member): TimeEntryTeamMemberData => $this->buildMember(
                $member,
                $this->workingDates($period, $member->id, $nonWorking),
                $entriesByUserId->get($member->id, collect()),
                $businessFunctionsByUserId->get($member->id, []),
                $absences,
            ))
            ->all();

        return ['is_full_list' => $isFullList, 'items' => $items];
    }

    /**
     * @return array{0: list<int>, 1: bool}
     */
    private function resolveMemberIds(User $actor): array
    {
        Gate::forUser($actor)->authorize('time-entries.viewAny');

        if ($actor->can('time-entries.viewAll')) {
            return [User::query()->where('is_active', true)->pluck('id')->all(), true];
        }

        $descendantIds = $this->subordinates->descendantIds($actor->id);
        abort_if($descendantIds === [], 403, __('You have no team members to show.'));

        return [$descendantIds, false];
    }

    /**
     * @return list<string>
     */
    private function workingDates(TimeEntryPeriod $period, int $userId, PersonNonWorkingDays $nonWorking): array
    {
        return array_values(array_filter(
            $period->dates(),
            static fn (string $date): bool => ! $nonWorking->isNonWorkingDay($userId, $date),
        ));
    }

    /**
     * `employment.primaryOperationalSite`/`employment.reportsTo` nested eager
     * loads: the profile plus its at-most-one physical site
     * (D-3), its manager set (spec 0166 D-7) and its job roles (spec 0271
     * D-11) in the same round trip as `roles`/`avatar`, so the whole member
     * list costs exactly 7 queries (users, employment, primaryOperationalSite,
     * reportsTo, jobRoles, roles, avatar)
     * no matter how many members are in $memberIds.
     *
     * @param  list<int>  $memberIds
     * @return Collection<int, User>
     */
    private function loadMembers(array $memberIds): Collection
    {
        return User::query()
            ->whereIn('id', $memberIds)
            ->with(['employment.primaryOperationalSite', 'employment.reportsTo:id,name', 'employment.jobRoles', 'roles', 'avatar'])
            ->orderBy('name')
            ->get();
    }

    /**
     * One query for the whole period's entries (`whereBetween`, mirroring
     * `TimeEntryDaySetBuilder::queryEntries`) plus one for `taskType` eager
     * loading — the non-working-day exclusion (D-11) happens in
     * `buildMember()` off this same batch, not with a second query.
     *
     * @param  list<int>  $memberIds
     * @return Collection<int, Collection<int, TimeEntry>> keyed by user_id
     */
    private function loadEntriesByUserId(array $memberIds, TimeEntryPeriod $period): Collection
    {
        return TimeEntry::query()
            ->whereIn('user_id', $memberIds)
            ->whereBetween('date', [$period->dateFrom, $period->dateTo])
            ->with('taskType')
            ->get()
            ->groupBy('user_id');
    }

    /**
     * Batches `business_functions`/`business_function_user` in exactly two
     * queries (the functions row set, then their member rows) instead of one
     * pair per member — `is_manager` reads off `business_functions.
     * manager_id` (the FUNCTION's manager), not a pivot column.
     *
     * @param  list<int>  $memberIds
     * @return Collection<int, list<array{id: int, name: string, is_manager: bool}>> keyed by user_id
     */
    private function loadBusinessFunctionsByUserId(array $memberIds): Collection
    {
        $functions = BusinessFunction::query()
            ->whereHas('users', fn ($query) => $query->whereIn('users.id', $memberIds))
            ->with(['users' => fn ($query) => $query->select('users.id')->whereIn('users.id', $memberIds)])
            ->get(['id', 'name', 'manager_id']);

        $byUserId = [];

        foreach ($functions as $function) {
            foreach ($function->users as $user) {
                $byUserId[$user->id][] = [
                    'id' => $function->id,
                    'name' => $function->name,
                    'is_manager' => $function->manager_id === $user->id,
                ];
            }
        }

        return collect($byUserId);
    }

    /**
     * @param  list<string>  $workingDates
     * @param  Collection<int, TimeEntry>  $entries  the member's WHOLE-period entries, pre-grouped
     * @param  list<array{id: int, name: string, is_manager: bool}>  $businessFunctions
     */
    private function buildMember(User $member, array $workingDates, Collection $entries, array $businessFunctions, DayAbsenceIndex $absences): TimeEntryTeamMemberData
    {
        $workingDateSet = array_flip($workingDates);
        $workingEntries = $entries->filter(
            static fn (TimeEntry $entry): bool => isset($workingDateSet[$entry->date->format('Y-m-d')]),
        );

        $baseTargetMinutes = $this->targetResolver->resolve($member->employment);
        $targetMinutes = array_sum(array_map(
            static fn (string $date): int => DayAbsenceIndex::reduceTarget($baseTargetMinutes, $absences->forDay($member->id, $date)),
            $workingDates,
        ));
        $trackedMinutes = (int) $workingEntries->sum('minutes');
        $trackedDays = $workingEntries
            ->map(static fn (TimeEntry $entry): string => $entry->date->format('Y-m-d'))
            ->unique()
            ->count();

        $managerIds = $member->employment?->reports_to_ids ?? [];
        sort($managerIds);

        return new TimeEntryTeamMemberData(
            user: $member,
            managerIds: $managerIds,
            jobRoles: $member->employment?->jobRoles->pluck('name')->sort()->values()->all() ?? [],
            businessFunctions: $businessFunctions,
            operationalSite: $member->employment?->primaryOperationalSite->first(),
            coverage: [
                'percentage' => $targetMinutes > 0 ? (int) round($trackedMinutes / $targetMinutes * 100) : 0,
                'working_days' => count($workingDates),
                'tracked_days' => $trackedDays,
            ],
            primaryCluster: $this->clusterCalculator->calculate($workingEntries, $trackedMinutes)[0] ?? null,
            activity: $this->activity($entries),
        );
    }

    /**
     * Spec 0460, D-6: how the member filled in the segnatempo, over EVERY day
     * of the period (a Saturday voce still has to carry its note).
     *
     * @param  Collection<int, TimeEntry>  $entries
     * @return array{tracked_minutes: int, tracked_days: int, entry_count: int, work_order_entry_count: int, work_order_entry_percentage: int|null, missing_note_count: int}
     */
    private function activity(Collection $entries): array
    {
        $entryCount = $entries->count();
        $workOrderEntryCount = $entries->whereNotNull('work_order_id')->count();

        return [
            'tracked_minutes' => (int) $entries->sum('minutes'),
            'tracked_days' => $entries->map(static fn (TimeEntry $entry): string => $entry->date->format('Y-m-d'))->unique()->count(),
            'entry_count' => $entryCount,
            'work_order_entry_count' => $workOrderEntryCount,
            'work_order_entry_percentage' => $entryCount > 0 ? (int) round($workOrderEntryCount / $entryCount * 100) : null,
            'missing_note_count' => $entries->filter(static fn (TimeEntry $entry): bool => $entry->requiresNote() && ! TimeEntryNote::isComplete($entry->notes))->count(),
        ];
    }
}
