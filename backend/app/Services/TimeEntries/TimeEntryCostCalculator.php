<?php

declare(strict_types=1);

namespace App\Services\TimeEntries;

use App\Models\EmploymentContract;
use App\Models\TimeEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The cost of single voci (spec 0460, D-3), valued with the same sources as
 * the internal labor cost of management control (`LaborCostSource`, spec
 * 0272/0277/0430): in a (user, month) with imported payroll the month cost is
 * spread over all the minutes the user logged in that month; otherwise the
 * hourly cost of the contract condition in force on the entry date. No
 * condition, or one without salary: null. Each voce is rounded to the cent
 * once; totals are sums of those rounded figures. Three queries whatever the
 * number of voci.
 */
final class TimeEntryCostCalculator
{
    private const int MINUTES_PER_HOUR = 60;

    private const int CENTS_PER_UNIT = 100;

    /**
     * @param  Collection<int, TimeEntry>  $entries
     * @return array<int, int|null> cost in cents by entry id
     */
    public function forEntries(Collection $entries): array
    {
        if ($entries->isEmpty()) {
            return [];
        }

        // Step 1: the payroll months of the users, with the minutes each month spreads over.
        $payrollMonths = $this->payrollMonths($entries);

        // Step 2: the contract conditions of the users, latest first.
        $conditions = $this->conditionsByUser($entries->pluck('user_id')->unique()->values()->all());

        // Step 3: one figure per voce.
        $costs = [];
        foreach ($entries as $entry) {
            $date = $entry->date->format('Y-m-d');
            $month = $payrollMonths[$entry->user_id.'|'.substr($date, 0, 7)] ?? null;
            $costs[$entry->id] = $month !== null
                ? (int) round($month['cost_cents'] * $entry->minutes / $month['minutes'])
                : $this->contractCost($conditions[$entry->user_id] ?? [], $date, $entry->minutes);
        }

        return $costs;
    }

    /**
     * @param  Collection<int, TimeEntry>  $entries
     * @param  array<int, int|null>  $costs  by entry id, as returned by forEntries()
     * @return array{total_cents: int, unpriced_minutes: int}
     */
    public static function summarize(Collection $entries, array $costs): array
    {
        $total = 0;
        $unpricedMinutes = 0;

        foreach ($entries as $entry) {
            $cost = $costs[$entry->id] ?? null;
            if ($cost === null) {
                $unpricedMinutes += $entry->minutes;
            } else {
                $total += $cost;
            }
        }

        return ['total_cents' => $total, 'unpriced_minutes' => $unpricedMinutes];
    }

    /**
     * @param  Collection<int, TimeEntry>  $entries
     * @return array<string, array{cost_cents: float, minutes: int}> keyed by "user_id|Y-m"
     */
    private function payrollMonths(Collection $entries): array
    {
        $userIds = $entries->pluck('user_id')->unique()->values()->all();
        $periods = $entries->map(static fn (TimeEntry $entry): string => $entry->date->format('Y-m'))->unique()->values()->all();

        $costs = DB::table('payroll_costs')
            ->whereIn('user_id', $userIds)
            ->whereIn('period', $periods)
            ->selectRaw('user_id, period, ROUND(SUM(total_cost) * 100) AS cost_cents')
            ->groupBy('user_id', 'period')
            ->get();

        if ($costs->isEmpty()) {
            return [];
        }

        $minutes = $this->monthMinutes($costs->pluck('user_id')->unique()->values()->all(), $costs->pluck('period')->all());

        $months = [];
        foreach ($costs as $row) {
            $key = $row->user_id.'|'.$row->period;
            if (($minutes[$key] ?? 0) > 0) {
                $months[$key] = ['cost_cents' => (float) $row->cost_cents, 'minutes' => $minutes[$key]];
            }
        }

        return $months;
    }

    /**
     * All the minutes of the users in the months given, whatever the filters of the caller (D-3).
     *
     * @param  array<int, int>  $userIds
     * @param  array<int, string>  $periods  `Y-m`
     * @return array<string, int> keyed by "user_id|Y-m"
     */
    private function monthMinutes(array $userIds, array $periods): array
    {
        sort($periods);
        $from = CarbonImmutable::createFromFormat('Y-m-d', $periods[0].'-01')->format('Y-m-d');
        $until = CarbonImmutable::createFromFormat('Y-m-d', end($periods).'-01')->endOfMonth()->format('Y-m-d');

        return DB::table('time_entries')
            ->whereIn('user_id', $userIds)
            ->whereBetween('date', [$from, $until])
            ->selectRaw('user_id, SUBSTR(date, 1, 7) AS period, SUM(minutes) AS month_minutes')
            ->groupBy('user_id', 'period')
            ->get()
            ->mapWithKeys(static fn (object $row): array => [$row->user_id.'|'.$row->period => (int) $row->month_minutes])
            ->all();
    }

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, list<array{starts_on: string, rate_cents: int|null}>> by user id, latest condition first
     */
    private function conditionsByUser(array $userIds): array
    {
        $conditions = EmploymentContract::query()
            ->join('employment_profiles', 'employment_profiles.id', '=', 'employment_contracts.employment_profile_id')
            ->whereIn('employment_profiles.user_id', $userIds)
            ->orderByDesc('employment_contracts.starts_on')
            ->orderByDesc('employment_contracts.id')
            ->get(['employment_contracts.*', 'employment_profiles.user_id AS profile_user_id']);

        $byUser = [];
        foreach ($conditions as $condition) {
            $rate = $condition->hourlyCost();
            $byUser[(int) $condition->getAttribute('profile_user_id')][] = [
                'starts_on' => $condition->starts_on->format('Y-m-d'),
                'rate_cents' => $rate === null ? null : (int) round((float) $rate * self::CENTS_PER_UNIT),
            ];
        }

        return $byUser;
    }

    /**
     * @param  list<array{starts_on: string, rate_cents: int|null}>  $conditions  latest first
     */
    private function contractCost(array $conditions, string $date, int $minutes): ?int
    {
        foreach ($conditions as $condition) {
            if ($condition['starts_on'] <= $date) {
                return $condition['rate_cents'] === null
                    ? null
                    : (int) round($minutes * $condition['rate_cents'] / self::MINUTES_PER_HOUR);
            }
        }

        return null;
    }
}
