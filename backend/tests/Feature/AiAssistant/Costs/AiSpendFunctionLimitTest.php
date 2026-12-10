<?php

use App\Enums\AiSpendPeriod;
use App\Models\AiSpendLimit;
use App\Models\BusinessFunction;
use App\Models\User;
use App\Services\AiAssistant\Costs\AiSpendLedger;
use App\Services\AiAssistant\Costs\AiSpendLimitReached;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// spec 0458: the limit of a whole function stops every person of the function; the cost splits equally among their functions

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00', 'Europe/Rome')));

/** A person with the given functions; each function gets its limit ($amount null: no row amount). */
function afl_member(array $limits): array
{
    $user = User::factory()->create();
    $functions = [];
    foreach ($limits as $name => $amount) {
        $function = BusinessFunction::factory()->create(['name' => $name]);
        AiSpendLimit::query()->create(['business_function_id' => $function->id, 'amount_usd' => $amount]);
        $user->businessFunctions()->attach($function->id);
        $functions[$name] = $function;
    }

    return [$user, $functions];
}

/** What a call of 3 $ for $user runs into: [scope, function name, zero] or [] when it goes through. */
function afl_refusal(User $user): array
{
    try {
        app(AiSpendLedger::class)->reserve(aic_turn_message($user), 1000, 500, aic_prices());
    } catch (AiSpendLimitReached $e) {
        return [$e->hit->scope, $e->hit->functionName, $e->hit->zero];
    }

    return [];
}

it('refuses a call that would pass the limit of the function and names the function', function () {
    [$user] = afl_member(['Formazione' => '2']);

    expect(afl_refusal($user))->toBe(['function', 'Formazione', false]);
});

it('lets the call go through while the limit of the function has room', function () {
    [$user] = afl_member(['Formazione' => '3']);

    expect(afl_refusal($user))->toBe([]);
});

it('stops a person of two functions when only one of them is exhausted, and divides the cost equally', function () {
    // 3 $ over two functions weigh 1.5 $ on each
    [$ok] = afl_member(['A' => '1.5', 'B' => '1.5']);
    [$stopped] = afl_member(['C' => '5', 'D' => '1.49']);

    expect(afl_refusal($ok))->toBe([])
        ->and(afl_refusal($stopped))->toBe(['function', 'D', false]);
});

it('ignores an empty limit and a function that is not active, and treats zero as a limit no reset lifts', function () {
    [$empty] = afl_member(['E' => null]);
    [$off, $functions] = afl_member(['F' => '1']);
    $functions['F']->update(['is_active' => false]);
    [$zero] = afl_member(['G' => '0']);

    expect(afl_refusal($empty))->toBe([])
        ->and(afl_refusal($off))->toBe([])
        ->and(afl_refusal($zero))->toBe(['function', 'G', true]);
});

it('says the limit that resets last when the person and the function are both exhausted', function (AiSpendPeriod $person, AiSpendPeriod $function, string $scope) {
    aic_caps('1', null);
    app(AiAssistantSettingsService::class)->current()->update(['spend_period_person' => $person, 'spend_period_function' => $function]);
    [$user] = afl_member(['Vendite' => '1']);

    expect(afl_refusal($user)[0])->toBe($scope);
})->with([
    'the function resets after the person' => [AiSpendPeriod::Daily, AiSpendPeriod::Monthly, 'function'],
    'the person resets after the function' => [AiSpendPeriod::Monthly, AiSpendPeriod::Daily, 'person'],
]);

it('reports the function whose spent amount passed the limit after the call', function () {
    [$user] = afl_member(['Acquisti' => '2']);
    $ledger = app(AiSpendLedger::class);

    $limit = $ledger->settle($ledger->reserve(aic_turn_message($user), 10, 10, aic_prices()), aic_usage('2.5'))->limit;

    expect([$limit->scope, $limit->functionName])->toBe(['function', 'Acquisti']);
});

it('keeps judging a turn by the functions photographed on its message when the person changes function meanwhile', function () {
    [$user, $functions] = afl_member(['Vecchia' => '2']);
    $new = BusinessFunction::factory()->create(['name' => 'Nuova']);
    AiSpendLimit::query()->create(['business_function_id' => $new->id, 'amount_usd' => '1']);
    $message = aic_turn_message($user);

    $user->businessFunctions()->sync([$new->id]);
    $ledger = app(AiSpendLedger::class);
    $refusal = fn () => rescue(fn () => $ledger->reserve($message->fresh(), 1000, 500, aic_prices()) && null, fn (AiSpendLimitReached $e) => $e->hit->functionName);

    // The 3 $ of the call weigh on the old function the message photographed, not on the new one that would refuse it too
    expect($refusal())->toBe('Vecchia');
});

it('keeps the amount for each person of the functions photographed on the message when the person changes function meanwhile', function () {
    $user = User::factory()->create();
    $old = BusinessFunction::factory()->create();
    $new = BusinessFunction::factory()->create();
    AiSpendLimit::query()->create(['business_function_id' => $old->id, 'member_amount_usd' => '1']);
    $user->businessFunctions()->attach($old->id);
    $message = aic_turn_message($user);

    $user->businessFunctions()->sync([$new->id]);
    $refusal = fn () => rescue(fn () => app(AiSpendLedger::class)->reserve($message->fresh(), 1000, 500, aic_prices()) && null, fn (AiSpendLimitReached $e) => $e->hit->scope);

    expect($refusal())->toBe('person');
});
