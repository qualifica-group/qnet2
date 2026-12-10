<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Enums\AiSpendPeriod;
use App\Enums\AiSpendSubjectKind;
use App\Models\AiAssistantSetting;
use App\Models\AiCostReservation;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Measures what a subject has spent (spec 0458): the sum of the costs registered in the cost ledger from the
 * start of its period (included) and after its last reset (excluded: a cost of the second of the reset is
 * stopped by it). A reset moves the start of the sum, never the ledger.
 */
class AiSpendMeter
{
    /** The start of the period after the current one: when the automatic reset of the subject comes. */
    public function nextResetAt(AiSpendSubject $subject, AiAssistantSetting $setting, CarbonInterface $now): CarbonImmutable
    {
        return $this->period($subject->kind, $setting)->nextStartAt($now);
    }

    /** Costs registered in the window of the subject, as a 12 decimals amount. */
    public function spent(AiSpendSubject $subject, AiAssistantSetting $setting, CarbonInterface $now): string
    {
        return match ($subject->kind) {
            AiSpendSubjectKind::Company => $this->spentByCompany($setting, $now),
            AiSpendSubjectKind::BusinessFunction => $this->spentByFunction($setting, $now, [(int) $subject->id])[$subject->id] ?? AiMoney::from('0'),
            AiSpendSubjectKind::Person => $this->spentByPerson([(int) $subject->id], $setting, $now)[$subject->id],
        };
    }

    /**
     * Costs registered in the window of every business function (or of $functionIds), by function id: in one
     * query, a function being measured on its shares of the entries.
     *
     * @param  list<int>|null  $functionIds
     * @return array<int, string>
     */
    public function spentByFunction(AiAssistantSetting $setting, CarbonInterface $now, ?array $functionIds = null): array
    {
        $query = DB::table('ai_cost_shares as s')
            ->join('ai_cost_entries as e', 'e.id', '=', 's.ai_cost_entry_id')
            ->leftJoin('ai_spend_limits as l', 'l.business_function_id', '=', 's.business_function_id')
            ->whereNotNull('s.business_function_id')
            ->when($functionIds !== null, fn ($q) => $q->whereIn('s.business_function_id', $functionIds))
            ->groupBy('s.business_function_id')
            ->selectRaw('s.business_function_id as function_id, sum(s.cost_usd) as total');

        return $this->inWindow($query, AiSpendSubjectKind::BusinessFunction, $setting, $now, 'l.reset_at')
            ->pluck('total', 'function_id')->map(fn ($total): string => AiMoney::from($total))->all();
    }

    /**
     * The spent amount of each person, from their own reset: one query whatever the number of people.
     *
     * @param  list<int>  $userIds
     * @return array<int, string>
     */
    public function spentByPerson(array $userIds, AiAssistantSetting $setting, CarbonInterface $now): array
    {
        $query = DB::table('ai_cost_entries as e')
            ->leftJoin('ai_spend_limits as l', 'l.user_id', '=', 'e.user_id')
            ->whereIn('e.user_id', $userIds)
            ->groupBy('e.user_id')->selectRaw('e.user_id, SUM(e.cost_usd) as spent');
        $rows = $this->inWindow($query, AiSpendSubjectKind::Person, $setting, $now, 'l.reset_at')->pluck('spent', 'user_id');

        return array_combine($userIds, array_map(fn (int $id): string => AiMoney::from($rows->get($id, 0)), $userIds)) ?: [];
    }

    private function spentByCompany(AiAssistantSetting $setting, CarbonInterface $now): string
    {
        $reset = $setting->spend_total_reset_at;
        $query = DB::table('ai_cost_entries as e')->when($reset !== null, fn ($q) => $q->where('e.created_at', '>', CarbonImmutable::instance($reset)->setTimezone((string) config('app.timezone'))));

        return AiMoney::from($this->inWindow($query, AiSpendSubjectKind::Company, $setting, $now, null)->sum('e.cost_usd'));
    }

    /**
     * The one window of the costs: from the start of the period of the kind, and after the reset kept in $resetColumn.
     */
    private function inWindow(Builder $query, AiSpendSubjectKind $kind, AiAssistantSetting $setting, CarbonInterface $now, ?string $resetColumn): Builder
    {
        $since = $this->period($kind, $setting)->startAt($now)->setTimezone((string) config('app.timezone'));

        return $query->where('e.created_at', '>=', $since)
            ->when($resetColumn !== null, fn ($q) => $q->where(fn ($q) => $q->whereNull($resetColumn)->orWhereColumn('e.created_at', '>', $resetColumn)));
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
                AiSpendSubjectKind::Company => $reservation->amount_usd,
                AiSpendSubjectKind::Person => $reservation->user_id === $subject->id ? $reservation->amount_usd : '0',
                AiSpendSubjectKind::BusinessFunction => $this->functionShare($reservation, (int) $subject->id),
            });
        }

        return AiMoney::from($sum);
    }

    private function functionShare(AiCostReservation $reservation, int $functionId): string
    {
        $ids = array_map('intval', $reservation->business_function_ids ?? []);

        return in_array($functionId, $ids, true) ? AiMoney::divide($reservation->amount_usd, count($ids)) : '0';
    }

    public function period(AiSpendSubjectKind $kind, AiAssistantSetting $setting): AiSpendPeriod
    {
        // A row created in this request has no column default loaded yet
        return match ($kind) {
            AiSpendSubjectKind::Company => $setting->spend_period_total,
            AiSpendSubjectKind::BusinessFunction => $setting->spend_period_function,
            AiSpendSubjectKind::Person => $setting->spend_period_person,
        } ?? AiSpendPeriod::Monthly;
    }
}
