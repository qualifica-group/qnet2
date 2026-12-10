<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Enums\AiTurnErrorCode;
use App\Enums\AiTurnStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Day-by-day series of the cost report: cost with its moving average and the requests (turns)
 * by outcome. One entry per calendar day of the period, days without activity included, so the
 * charts need no gaps logic. Reads ai_turns for counts only: never a message or a conversation.
 */
class AiCostDailySeries
{
    public const int MOVING_AVERAGE_DAYS = 7;

    /** Turn outcomes shown in the report; a turn still queued, running or waiting has no outcome yet. */
    public const array OUTCOMES = ['completed', 'failed', 'limit_reached'];

    /**
     * @param  array<string, string>  $costByDate  cost_usd keyed by `Y-m-d`
     * @return list<array{date: string, cost_usd: string, moving_average_usd: string, completed: int, failed: int, limit_reached: int}>
     */
    public function build(CarbonImmutable $from, CarbonImmutable $to, array $costByDate): array
    {
        $outcomes = $this->outcomesByDate($from, $to);
        $series = [];
        $costs = [];

        for ($day = $from; $day->lessThanOrEqualTo($to); $day = $day->addDay()) {
            $date = $day->toDateString();
            $costs[] = $costByDate[$date] ?? AiMoney::from(0);
            $window = array_slice($costs, -self::MOVING_AVERAGE_DAYS);
            $series[] = [
                'date' => $date,
                'cost_usd' => end($costs),
                // Partial window at the start of the period: the average of the days so far.
                'moving_average_usd' => AiMoney::divide(array_reduce($window, AiMoney::add(...), AiMoney::from(0)), count($window)),
                ...($outcomes[$date] ?? array_fill_keys(self::OUTCOMES, 0)),
            ];
        }

        return $series;
    }

    /**
     * @return array<string, array<string, int>>
     */
    private function outcomesByDate(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $period = fn (Builder $query, string $day): Builder => $query
            ->where(DB::raw($day), '>=', $from->toDateString())
            ->where(DB::raw($day), '<=', $to->toDateString());

        // The live turns and the outcomes kept from the conversations deleted since
        $live = $period(DB::table('ai_turns')->whereIn('status', AiTurnOutcomeArchive::OUTCOME_STATUSES), AiTurnOutcomeArchive::DAY_EXPRESSION)
            ->selectRaw(AiTurnOutcomeArchive::DAY_EXPRESSION.' as day, status, error_code');
        $archived = $period(DB::table('ai_archived_turn_outcomes'), 'day')->select('day', 'status', 'error_code');

        $rows = DB::query()->fromSub($live->unionAll($archived), 'outcomes')
            ->groupBy('day', 'status', 'error_code')
            ->selectRaw('day, status, error_code, COUNT(*) as turns')
            ->get();

        $byDate = [];
        foreach ($rows as $row) {
            $counts = &$byDate[(string) $row->day];
            $counts ??= array_fill_keys(self::OUTCOMES, 0);
            $counts[$this->outcome($row->status, $row->error_code)] += (int) $row->turns;
            unset($counts);
        }

        return $byDate;
    }

    private function outcome(string $status, ?string $errorCode): string
    {
        if ($status === AiTurnStatus::Completed->value) {
            return 'completed';
        }

        return $status === AiTurnStatus::LimitReached->value || in_array($errorCode, [AiTurnErrorCode::LimitPerson->value, AiTurnErrorCode::LimitTotal->value], true)
            ? 'limit_reached'
            : 'failed';
    }
}
