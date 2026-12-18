<?php

declare(strict_types=1);

namespace App\DataObjects\TimeEntries;

use App\Models\OperationalSite;
use App\Models\User;

/**
 * One row of GET /api/time-entries/stats/team (spec 0122, D-10/D-11; spec
 * 0166 D-7/data_contract): a member's identity/org data plus the SAME pulse
 * formula (`coverage` + `primary_cluster`) `TimeEntryStatsService::pulse()`
 * computes for a single user, here batched across the whole team by
 * `TimeEntryTeamPulseService` — see that class for the no-N+1 story.
 */
final readonly class TimeEntryTeamMemberData
{
    /**
     * @param  list<int>  $managerIds  ascending, [] if none (spec 0166 data_contract)
     * @param  list<string>  $jobRoles  names, alphabetical, [] if none (spec 0271 D-11)
     * @param  list<array{id: int, name: string, is_manager: bool}>  $businessFunctions
     * @param  array{percentage: int, working_days: int, tracked_days: int}  $coverage
     * @param  array{task_type: array{id: int, name: string, color: ?string, icon: ?string}, minutes: int, percentage: int}|null  $primaryCluster
     * @param  array{tracked_minutes: int, tracked_days: int, entry_count: int, work_order_entry_count: int, work_order_entry_percentage: int|null, missing_note_count: int}  $activity  spec 0460 D-6, every day of the period
     */
    public function __construct(
        public User $user,
        public array $managerIds,
        public array $jobRoles,
        public array $businessFunctions,
        public ?OperationalSite $operationalSite,
        public array $coverage,
        public ?array $primaryCluster,
        public array $activity,
    ) {}
}
