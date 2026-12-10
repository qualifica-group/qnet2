<?php

declare(strict_types=1);

namespace App\Enums;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Period of a spend limit (spec 0458): the calendar day, week (from Monday) or month, computed on the
 * Italian calendar and returned as UTC instants, so a period lasts 23 or 25 hours on the days the clocks change.
 */
enum AiSpendPeriod: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $period): string => $period->value, self::cases());
    }

    /** First instant of the period that holds $at. */
    public function startAt(CarbonInterface $at): CarbonImmutable
    {
        return $this->localStart($at)->utc();
    }

    /** First instant of the period after the one that holds $at: the next automatic reset. */
    public function nextStartAt(CarbonInterface $at): CarbonImmutable
    {
        $start = $this->localStart($at);

        $next = match ($this) {
            self::Daily => $start->addDay(),
            self::Weekly => $start->addWeek(),
            self::Monthly => $start->addMonthNoOverflow(),
        };

        return $next->utc();
    }

    private function localStart(CarbonInterface $at): CarbonImmutable
    {
        $local = CarbonImmutable::instance($at)->setTimezone((string) config('ai-assistant.costs.period_timezone'));

        return match ($this) {
            self::Daily => $local->startOfDay(),
            self::Weekly => $local->startOfWeek(CarbonInterface::MONDAY),
            self::Monthly => $local->startOfMonth(),
        };
    }
}
