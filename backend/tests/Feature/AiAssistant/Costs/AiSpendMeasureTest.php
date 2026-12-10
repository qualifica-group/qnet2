<?php

use App\Enums\AiSpendPeriod;
use App\Models\AiCostEntry;
use App\Models\AiCostReservation;
use App\Models\AiSpendLimit;
use App\Models\BusinessFunction;
use App\Models\User;
use App\Services\AiAssistant\Costs\AiSpendLedger;
use App\Services\AiAssistant\Costs\AiSpendLimitReached;
use App\Services\AiAssistant\Costs\AiSpendMeter;
use App\Services\AiAssistant\Costs\AiSpendSubject;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// spec 0458: the spent amount is summed from the cost ledger, from the latest of the period start and the last reset

function asm_at(string $italian): CarbonImmutable
{
    return CarbonImmutable::parse($italian, 'Europe/Rome');
}

function asm_periods(AiSpendPeriod $company, AiSpendPeriod $function, AiSpendPeriod $person): void
{
    app(AiAssistantSettingsService::class)->current()->update([
        'spend_period_total' => $company, 'spend_period_function' => $function, 'spend_period_person' => $person,
    ]);
}

/** A call of $user that costs $cost, recorded at the instant the test is travelled to. */
function asm_spend(User $user, string $cost): void
{
    $ledger = app(AiSpendLedger::class);
    $ledger->settle($ledger->reserve(aic_turn_message($user), 10, 10, aic_prices()), aic_usage($cost));
}

/** Whether a call of 3 $ (1000 bytes, 500 tokens) of $user fits under the caps now. */
function asm_has_room(User $user): bool
{
    $ledger = app(AiSpendLedger::class);
    try {
        $ledger->release($ledger->reserve(aic_turn_message($user), 1000, 500, aic_prices()));

        return true;
    } catch (AiSpendLimitReached) {
        return false;
    }
}

it('keeps the cost on the right side of Italian midnight, Monday and day 1, also on the days the clocks change', function (AiSpendPeriod $period, string $spentAt, string $stillBlockedAt, string $freeAt) {
    aic_caps('5', null);
    asm_periods(AiSpendPeriod::Monthly, AiSpendPeriod::Monthly, $period);
    $user = User::factory()->create();

    $this->travelTo(asm_at($spentAt));
    asm_spend($user, '4');
    $this->travelTo(asm_at($stillBlockedAt));
    $blocked = ! asm_has_room($user);
    $this->travelTo(asm_at($freeAt));

    expect($blocked)->toBeTrue()->and(asm_has_room($user))->toBeTrue();
})->with([
    'midnight' => [AiSpendPeriod::Daily, '2026-12-10 23:30', '2026-12-10 23:59', '2026-12-11 00:30'],
    'sunday to Monday' => [AiSpendPeriod::Weekly, '2026-12-13 23:30', '2026-12-13 23:59', '2026-12-14 00:30'],
    'Monday to the next Monday' => [AiSpendPeriod::Weekly, '2026-12-14 00:30', '2026-12-20 23:59', '2026-12-21 00:30'],
    'end of the month' => [AiSpendPeriod::Monthly, '2026-11-30 23:30', '2026-11-30 23:59', '2026-12-01 00:30'],
    'day the clocks go forward (23 hours)' => [AiSpendPeriod::Daily, '2026-03-29 00:30', '2026-03-29 23:30', '2026-03-30 00:30'],
    'day the clocks go back (25 hours)' => [AiSpendPeriod::Daily, '2026-10-25 00:30', '2026-10-25 23:30', '2026-10-26 00:30'],
]);

it('counts the spend already made in the new current period when the period changes', function () {
    aic_caps('5', null);
    asm_periods(AiSpendPeriod::Monthly, AiSpendPeriod::Monthly, AiSpendPeriod::Monthly);
    [$yesterday, $today] = [User::factory()->create(), User::factory()->create()];
    $this->travelTo(asm_at('2026-12-09 12:00'));
    asm_spend($yesterday, '4');
    $this->travelTo(asm_at('2026-12-10 12:00'));
    asm_spend($today, '4');

    expect(asm_has_room($yesterday))->toBeFalse();
    asm_periods(AiSpendPeriod::Monthly, AiSpendPeriod::Monthly, AiSpendPeriod::Daily);

    expect(asm_has_room($yesterday))->toBeTrue()->and(asm_has_room($today))->toBeFalse();
});

it('forgets the costs before the last reset of the company, and counts a call booked before the reset but settled after it', function () {
    aic_caps(null, '6');
    $ledger = app(AiSpendLedger::class);
    $this->travelTo(asm_at('2026-12-10 10:00'));
    asm_spend(User::factory()->create(), '4');
    $open = $ledger->reserve(aic_turn_message(), 10, 10, aic_prices());
    expect(asm_has_room(User::factory()->create()))->toBeFalse();

    $this->travelTo(asm_at('2026-12-10 10:05'));
    app(AiAssistantSettingsService::class)->current()->update(['spend_total_reset_at' => now()]);
    $ledger->release($open);
    expect(asm_has_room(User::factory()->create()))->toBeTrue();

    $this->travelTo(asm_at('2026-12-10 10:06'));
    $reserved = $ledger->reserve(aic_turn_message(), 10, 10, aic_prices());
    $this->travelTo(asm_at('2026-12-10 10:07'));
    app(AiAssistantSettingsService::class)->current()->update(['spend_total_reset_at' => now()]);
    $this->travelTo(asm_at('2026-12-10 10:08'));
    $ledger->settle($reserved, aic_usage('4'));

    expect(asm_has_room(User::factory()->create()))->toBeFalse();
});

it('measures a person from the reset on the person row, and never reaches back before the period start', function () {
    aic_caps('5', null);
    $user = User::factory()->create();
    $this->travelTo(asm_at('2026-12-10 10:00'));
    asm_spend($user, '4');
    expect(asm_has_room($user))->toBeFalse();

    $this->travelTo(asm_at('2026-12-10 10:05'));
    AiSpendLimit::query()->create(['user_id' => $user->id, 'reset_at' => now()]);
    expect(asm_has_room($user))->toBeTrue();

    $this->travelTo(asm_at('2026-12-10 10:30'));
    asm_spend($user, '4');
    asm_periods(AiSpendPeriod::Monthly, AiSpendPeriod::Monthly, AiSpendPeriod::Daily);
    $this->travelTo(asm_at('2026-12-11 10:00'));

    // the cost is after the reset but before the start of the day: the later of the two bounds wins
    expect(asm_has_room($user))->toBeTrue();
});

it('measures the three kinds of subject from the ledger: company, function by its equal shares, person', function () {
    $user = User::factory()->create();
    [$a, $b] = BusinessFunction::factory()->count(2)->create()->all();
    $user->businessFunctions()->attach([$a->id, $b->id]);
    $this->travelTo(asm_at('2026-12-10 10:00'));
    asm_spend($user, '1');
    asm_spend(User::factory()->create(), '2');

    expect(aic_spent(AiSpendSubject::company()))->toBe('3.000000000000')
        ->and(aic_spent(AiSpendSubject::person($user->id)))->toBe('1.000000000000')
        ->and(aic_spent(AiSpendSubject::businessFunction($a->id)))->toBe('0.500000000000');

    $this->travelTo(asm_at('2026-12-10 10:05'));
    AiSpendLimit::query()->create(['business_function_id' => $a->id, 'reset_at' => now()]);
    // REQUIREMENT CHANGED (review of spec 0458): a cost of the second of the reset no longer counts, so the new cost comes a second later
    $this->travelTo(asm_at('2026-12-10 10:05:01'));
    asm_spend($user, '1');

    expect(aic_spent(AiSpendSubject::businessFunction($a->id)))->toBe('0.500000000000')
        ->and(aic_spent(AiSpendSubject::businessFunction($b->id)))->toBe('1.000000000000');
});

it('weighs an open reservation on each function of the person by the same share', function () {
    $user = User::factory()->create();
    [$a, $b] = BusinessFunction::factory()->count(2)->create()->all();
    $user->businessFunctions()->attach([$a->id, $b->id]);
    app(AiSpendLedger::class)->reserve(aic_turn_message($user), 1000, 500, aic_prices());
    $open = AiCostReservation::query()->get();
    $meter = app(AiSpendMeter::class);

    expect($meter->reserved(AiSpendSubject::businessFunction($a->id), $open))->toBe('1.500000000000')
        ->and($meter->reserved(AiSpendSubject::person($user->id), $open))->toBe('3.000000000000')
        ->and($meter->reserved(AiSpendSubject::person($user->id + 1), $open))->toBe('0.000000000000')
        ->and($meter->reserved(AiSpendSubject::company(), $open))->toBe('3.000000000000');
});

it('writes the Italian day on a new cost, so the costs page and the limits speak of the same day', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-31 23:30:00', 'UTC'));
    $ledger = app(AiSpendLedger::class);

    $entry = $ledger->settle($ledger->reserve(aic_turn_message(), 10, 10, aic_prices()), aic_usage())->entry;

    expect(AiCostEntry::query()->findOrFail($entry->id)->incurred_on->toDateString())->toBe('2027-01-01');
});

it('does not count after a manual reset the cost registered in the same second', function () {
    aic_caps('5', '5');
    $this->travelTo(asm_at('2026-12-10 10:00'));
    $user = User::factory()->create();
    asm_spend($user, '4');
    expect(asm_has_room($user))->toBeFalse();

    AiSpendLimit::query()->create(['user_id' => $user->id, 'reset_at' => now()]);
    app(AiAssistantSettingsService::class)->current()->update(['spend_total_reset_at' => now()]);

    expect(asm_has_room($user))->toBeTrue()->and(aic_spent(AiSpendSubject::company()))->toBe('0.000000000000');
});

it('counts the cost registered at the very instant the period starts', function () {
    aic_caps('5', null);
    $user = User::factory()->create();
    $this->travelTo(asm_at('2026-12-01 00:00'));
    asm_spend($user, '4');
    $this->travelTo(asm_at('2026-12-10 10:00'));

    expect(asm_has_room($user))->toBeFalse();
});
