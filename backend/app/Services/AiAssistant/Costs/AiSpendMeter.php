<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Enums\AiSpendPeriod;
use App\Models\AiAssistantSetting;
use App\Models\AiCostReservation;
use App\Models\AiSpendLimit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Measures what a subject has spent (spec 0458): the sum of the costs registered in the cost ledger from the
 * latest of the start of its period and its last reset. A reset moves the start of the sum, never the ledger.
 */
class AiSpendMeter
{
    /**
     * The first instant the costs of the subject count from.
     */
    public function windowStart(AiSpendSubject $subject, AiAssistantSetting $setting, CarbonInterface $now): CarbonImmutable
    {
        $start = $this->period($subject, $setting)->startAt($now);
        $reset = $this->resetAt($subject, $setting);

        return $reset !== null && $reset->greaterThan($start) ? CarbonImmutable::instance($reset)->utc() : $start;
    }

    /** The start of the period after the current one: when the automatic reset of the subject comes. */
    public function nextResetAt(AiSpendSubject $subject, AiAssistantSetting $setting, CarbonInterface $now): CarbonImmutable
    {
        return $this->period($subject, $setting)->nextStartAt($now);
    }

    /** Costs registered in the window of the subject, as a 12 decimals amount. */
    public function spent(AiSpendSubject $subject, AiAssistantSetting $setting, CarbonInterface $now): string
    {
        $since = $this->windowStart($subject, $setting, $now)->setTimezone((string) config('app.timezone'));
        $isFunction = $subject->kind === AiSpendSubject::BUSINESS_FUNCTION;
        // A function is measured on its shares of the entries, the company and a person on the entries themselves
        $query = $isFunction
            ? DB::table('ai_cost_shares as s')->join('ai_cost_entries as e', 'e.id', '=', 's.ai_cost_entry_id')->where('s.business_function_id', $subject->id)
            : DB::table('ai_cost_entries as e')->when($subject->kind === AiSpendSubject::PERSON, fn ($q) => $q->where('e.user_id', $subject->id));

        return AiMoney::from($query->where('e.created_at', '>=', $since)->sum($isFunction ? 's.cost_usd' : 'e.cost_usd'));
    }

    /**
     * Costs registered in the window of every business function, by function id: the same measure as
     * `spent()` for each of them, in one query for the list of the limits.
     *
     * @return array<int, string>
     */
    public function spentByFunction(AiAssistantSetting $setting, CarbonInterface $now): array
    {
        $since = $this->period(AiSpendSubject::businessFunction(0), $setting)->startAt($now)->setTimezone((string) config('app.timezone'));

        return DB::table('ai_cost_shares as s')
            ->join('ai_cost_entries as e', 'e.id', '=', 's.ai_cost_entry_id')
            ->leftJoin('ai_spend_limits as l', 'l.business_function_id', '=', 's.business_function_id')
            ->where('e.created_at', '>=', $since)
            ->where(fn ($q) => $q->whereNull('l.reset_at')->orWhereColumn('e.created_at', '>=', 'l.reset_at'))
            ->whereNotNull('s.business_function_id')
            ->groupBy('s.business_function_id')
            ->selectRaw('s.business_function_id as function_id, sum(s.cost_usd) as total')
            ->pluck('total', 'function_id')
            ->map(fn ($total): string => AiMoney::from($total))->all();
    }

    /**
     * The spent amount of each person, from their own reset: one query whatever the number of people. Same
     * window as `spent()`: the latest of the start of the period and the last reset of the person.
     *
     * @param  list<int>  $userIds
     * @return array<int, string>
     */
    public function spentByPerson(array $userIds, AiAssistantSetting $setting, CarbonInterface $now): array
    {
        $since = $this->period(AiSpendSubject::person(0), $setting)->startAt($now)->setTimezone((string) config('app.timezone'));
        $rows = DB::table('ai_cost_entries as e')
            ->leftJoin('ai_spend_limits as l', 'l.user_id', '=', 'e.user_id')
            ->whereIn('e.user_id', $userIds)->where('e.created_at', '>=', $since)
            ->where(fn ($q) => $q->whereNull('l.reset_at')->orWhereColumn('e.created_at', '>=', 'l.reset_at'))
            ->groupBy('e.user_id')->selectRaw('e.user_id, SUM(e.cost_usd) as spent')->pluck('spent', 'user_id');

        return array_combine($userIds, array_map(fn (int $id): string => AiMoney::from($rows->get($id, 0)), $userIds)) ?: [];
    }

    /**
     * What the open reservations weigh on the subject: all of them on the company, those of the person on
     * the person, and on a function the same equal share of each reservation that photographed it.
     *
     * @param  Collection<int, AiCostReservation>  $open
     */
    public function reserved(AiSpendSubject $subject, Collection $open): string
    {
        $sum = '0';
        foreach ($open as $reservation) {
            $sum = AiMoney::add($sum, match ($subject->kind) {
                AiSpendSubject::COMPANY => $reservation->amount_usd,
                AiSpendSubject::PERSON => $reservation->user_id === $subject->id ? $reservation->amount_usd : '0',
                default => $this->functionShare($reservation, (int) $subject->id),
            });
        }

        return AiMoney::from($sum);
    }

    private function functionShare(AiCostReservation $reservation, int $functionId): string
    {
        $ids = array_map('intval', $reservation->business_function_ids ?? []);

        return in_array($functionId, $ids, true) ? AiMoney::divide($reservation->amount_usd, count($ids)) : '0';
    }

    public function period(AiSpendSubject $subject, AiAssistantSetting $setting): AiSpendPeriod
    {
        // A row created in this request has no column default loaded yet
        return match ($subject->kind) {
            AiSpendSubject::COMPANY => $setting->spend_period_total,
            AiSpendSubject::BUSINESS_FUNCTION => $setting->spend_period_function,
            default => $setting->spend_period_person,
        } ?? AiSpendPeriod::Monthly;
    }

    private function resetAt(AiSpendSubject $subject, AiAssistantSetting $setting): ?CarbonInterface
    {
        return match ($subject->kind) {
            AiSpendSubject::COMPANY => $setting->spend_total_reset_at,
            AiSpendSubject::BUSINESS_FUNCTION => AiSpendLimit::query()->where('business_function_id', $subject->id)->first()?->reset_at,
            default => AiSpendLimit::query()->where('user_id', $subject->id)->first()?->reset_at,
        };
    }
}
