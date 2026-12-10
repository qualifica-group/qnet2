<?php

use App\Enums\AiSpendPeriod;
use Carbon\CarbonImmutable;

/** UTC instants of the start of the period that holds $at and of the next one, as ISO strings. */
function asp_bounds(AiSpendPeriod $period, string $at): array
{
    $instant = CarbonImmutable::parse($at, 'UTC');

    return [$period->startAt($instant)->toIso8601ZuluString(), $period->nextStartAt($instant)->toIso8601ZuluString()];
}

// spec 0458: the periods are calendar periods of the Italian day, compared with UTC instants
it('starts the day at Italian midnight and lasts 23 hours when the clocks go forward and 25 when they go back', function () {
    expect(asp_bounds(AiSpendPeriod::Daily, '2026-12-10 12:00:00'))->toBe(['2026-12-09T23:00:00Z', '2026-12-10T23:00:00Z'])
        ->and(asp_bounds(AiSpendPeriod::Daily, '2026-03-29 12:00:00'))->toBe(['2026-03-28T23:00:00Z', '2026-03-29T22:00:00Z'])
        ->and(asp_bounds(AiSpendPeriod::Daily, '2026-10-25 12:00:00'))->toBe(['2026-10-24T22:00:00Z', '2026-10-25T23:00:00Z']);
});

it('starts the week on Monday and the month on day 1, in Italian time', function () {
    expect(asp_bounds(AiSpendPeriod::Weekly, '2026-12-09 10:00:00'))->toBe(['2026-12-06T23:00:00Z', '2026-12-13T23:00:00Z'])
        ->and(asp_bounds(AiSpendPeriod::Weekly, '2026-03-29 12:00:00'))->toBe(['2026-03-22T23:00:00Z', '2026-03-29T22:00:00Z'])
        ->and(asp_bounds(AiSpendPeriod::Monthly, '2026-12-15 10:00:00'))->toBe(['2026-11-30T23:00:00Z', '2026-12-31T23:00:00Z']);
});

it('puts a cost just after Italian midnight in the new period although the UTC date is still the old one', function () {
    // 2026-12-31 23:30 UTC is 00:30 of 1 January in Italy
    expect(asp_bounds(AiSpendPeriod::Monthly, '2026-12-31 23:30:00'))->toBe(['2026-12-31T23:00:00Z', '2027-01-31T23:00:00Z'])
        ->and(asp_bounds(AiSpendPeriod::Monthly, '2026-12-31 22:59:59'))->toBe(['2026-11-30T23:00:00Z', '2026-12-31T23:00:00Z']);
});
