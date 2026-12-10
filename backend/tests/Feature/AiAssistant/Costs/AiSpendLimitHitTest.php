<?php

use App\Enums\AiSpendPeriod;
use App\Models\User;
use App\Services\AiAssistant\Costs\AiPriceCeiling;
use App\Services\AiAssistant\Costs\AiSpendLedger;
use App\Services\AiAssistant\Costs\AiSpendLimitReached;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// spec 0458: a refused call or a call that passes a limit says which limit it is and when that limit resets

function ash_periods(AiSpendPeriod $person, AiSpendPeriod $company): void
{
    app(AiAssistantSettingsService::class)->current()->update(['spend_period_person' => $person, 'spend_period_total' => $company]);
}

/** The limit a call of 3 $ runs into, as the exception says it: [scope, next reset in UTC, function name, zero]. */
function ash_refusal(): array
{
    try {
        app(AiSpendLedger::class)->reserve(aic_turn_message(), 1000, 500, aic_prices());
    } catch (AiSpendLimitReached $e) {
        return [$e->hit->scope, $e->hit->resetsAt->toIso8601ZuluString(), $e->hit->functionName, $e->hit->zero];
    }

    return [];
}

const ASH_NEXT_DAY = '2026-12-10T23:00:00Z';
const ASH_NEXT_WEEK = '2026-12-13T23:00:00Z';
const ASH_NEXT_MONTH = '2026-12-31T23:00:00Z';

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00', 'Europe/Rome')));

it('tells the scope, the next reset of that scope, no function and that the limit is not zero', function () {
    aic_caps('1', null);
    ash_periods(AiSpendPeriod::Weekly, AiSpendPeriod::Monthly);

    expect(ash_refusal())->toBe(['person', ASH_NEXT_WEEK, null, false]);
});

it('names the limit that resets last when several are reached together', function (AiSpendPeriod $person, AiSpendPeriod $company, array $expected) {
    aic_caps('1', '1');
    ash_periods($person, $company);

    expect(ash_refusal())->toBe($expected);
})->with([
    'the company resets after the person' => [AiSpendPeriod::Daily, AiSpendPeriod::Monthly, ['total', ASH_NEXT_MONTH, null, false]],
    'the person resets after the company' => [AiSpendPeriod::Monthly, AiSpendPeriod::Daily, ['person', ASH_NEXT_MONTH, null, false]],
    'the same reset: the person' => [AiSpendPeriod::Weekly, AiSpendPeriod::Weekly, ['person', ASH_NEXT_WEEK, null, false]],
]);

it('puts a limit at zero before any other, because a reset does not help', function () {
    aic_caps('0', '1');
    ash_periods(AiSpendPeriod::Daily, AiSpendPeriod::Monthly);

    expect(ash_refusal())->toBe(['person', ASH_NEXT_DAY, null, true]);
});

it('carries the same facts in the result of the call that passes a limit', function () {
    aic_caps('2', '2');
    ash_periods(AiSpendPeriod::Weekly, AiSpendPeriod::Monthly);
    $ledger = app(AiSpendLedger::class);

    $limit = $ledger->settle($ledger->reserve(aic_turn_message(User::factory()->create()), 10, 10, aic_prices()), aic_usage('9'))->limit;

    expect([$limit->scope, $limit->resetsAt->toIso8601ZuluString(), $limit->functionName, $limit->zero])->toBe(['total', ASH_NEXT_MONTH, null, false]);
});

it('refuses a free call when the limit is zero', function () {
    aic_caps('0', null);

    try {
        app(AiSpendLedger::class)->reserve(aic_turn_message(), 1000, 500, new AiPriceCeiling('0', '0', '0'));
        $zero = null;
    } catch (AiSpendLimitReached $e) {
        $zero = $e->hit->zero;
    }

    expect($zero)->toBeTrue();
});
