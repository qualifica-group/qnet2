<?php

use App\Models\AiAssistantSetting;
use App\Models\AiCostEntry;
use App\Models\AiSpendLimit;
use App\Models\BusinessFunction;
use App\Models\User;
use App\Services\AiAssistant\Costs\AiSpendLedger;
use App\Services\AiAssistant\Costs\AiSpendSubject;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

// spec 0458, ticket 05: the limit of each business function and of each of its people

const FUNCTIONS_URL = '/api/ai-assistant/spend-limits/functions';

beforeEach(function () {
    $this->admin = ais_super_admin();
    Sanctum::actingAs($this->admin);
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00', 'Europe/Rome'));
});

/** The cost of one call of $user, split among the functions of the person. */
function fsl_spend(User $user, string $cost): void
{
    $ledger = app(AiSpendLedger::class);
    $ledger->settle($ledger->reserve(aic_turn_message($user), 10, 10, aic_prices()), aic_usage($cost));
}

/** @return array<string, mixed> the row of the function in the reading */
function fsl_row(int $id): array
{
    return collect(test()->getJson(FUNCTIONS_URL)->assertOk()->json('data.items'))->firstWhere('id', $id);
}

it('answers 401 without a token and 403 to who is not super-admin, on the three routes', function () {
    $function = BusinessFunction::factory()->create();
    app('auth')->forgetGuards();
    $this->getJson(FUNCTIONS_URL)->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());
    $this->getJson(FUNCTIONS_URL)->assertForbidden();
    $this->putJson(FUNCTIONS_URL, ['period' => 'daily', 'items' => []])->assertForbidden();
    $this->postJson(FUNCTIONS_URL."/{$function->id}/reset")->assertForbidden();
});

it('lists every active function, with and without a type, and none that is not active', function () {
    BusinessFunction::factory()->businessUnit()->create(['name' => 'Alfa']);
    BusinessFunction::factory()->create(['name' => 'Beta', 'is_business_unit' => false, 'is_business_service' => false]);
    BusinessFunction::factory()->create(['name' => 'Gamma', 'is_business_unit' => false, 'is_business_service' => true]);
    BusinessFunction::factory()->inactive()->create(['name' => 'Spenta']);

    $data = $this->getJson(FUNCTIONS_URL)->assertOk()->json('data');

    expect(array_column($data['items'], 'name'))->toBe(['Alfa', 'Beta', 'Gamma'])
        ->and(array_column($data['items'], 'type'))->toBe(['business_unit', null, 'business_service'])
        ->and($data['period'])->toBe('monthly')
        ->and($data['next_reset_at'])->toBe('2026-12-31T23:00:00+00:00');
});

it('reads the amounts, the people of the function and what it spent in the period', function () {
    $function = BusinessFunction::factory()->create();
    $other = BusinessFunction::factory()->create();
    [$a, $b] = User::factory()->count(2)->create();
    $off = User::factory()->create(['is_active' => false]);
    $function->users()->attach([$a->id, $b->id, $off->id]);
    $other->users()->attach($b->id);
    AiSpendLimit::query()->create(['business_function_id' => $function->id, 'amount_usd' => '40', 'member_amount_usd' => '7.5', 'updated_by_id' => $this->admin->id]);
    fsl_spend($a, '2');
    fsl_spend($b, '3');

    $row = fsl_row($function->id);

    // the person with two functions weighs half of her 3 $ on each
    expect($row['members_count'])->toBe(2)
        ->and($row['amount_usd'])->toBe('40.00')->and($row['member_amount_usd'])->toBe('7.50')
        ->and($row['spent_usd'])->toBe('3.500000000000')
        ->and($row['spent_usd'])->toBe(aic_spent(AiSpendSubject::businessFunction($function->id)))
        ->and($row['updated_by'])->toBe(['id' => $this->admin->id, 'name' => 'Ada Admin'])
        ->and($row['reset_at'])->toBeNull()->and($row['reset_by'])->toBeNull();
});

it('reads a function that has no row as empty amounts', function () {
    $function = BusinessFunction::factory()->create();

    expect(fsl_row($function->id))->toMatchArray(['amount_usd' => null, 'member_amount_usd' => null, 'updated_at' => null, 'updated_by' => null, 'members_count' => 0]);
});

it('reads with the same number of queries whatever the number of functions', function () {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(FUNCTIONS_URL)->assertOk();

        return count(DB::getQueryLog());
    };
    $this->getJson(FUNCTIONS_URL)->assertOk(); // the first read creates the settings row
    $first = BusinessFunction::factory()->create();
    AiSpendLimit::query()->create(['business_function_id' => $first->id, 'amount_usd' => '5', 'reset_at' => now(), 'reset_by_id' => $this->admin->id, 'updated_by_id' => $this->admin->id]);
    $few = $count();

    foreach (BusinessFunction::factory()->count(6)->create() as $function) {
        AiSpendLimit::query()->create(['business_function_id' => $function->id, 'amount_usd' => '5', 'reset_at' => now(), 'reset_by_id' => $this->admin->id, 'updated_by_id' => $this->admin->id]);
        $function->users()->attach(User::factory()->create());
    }

    expect($count())->toBe($few);
});

it('saves the period and the two amounts of the changed functions only, and answers the reading', function () {
    [$a, $b] = BusinessFunction::factory()->count(2)->create();
    AiSpendLimit::query()->create(['business_function_id' => $b->id, 'amount_usd' => '9']);

    $this->putJson(FUNCTIONS_URL, ['period' => 'weekly', 'items' => [['id' => $a->id, 'amount_usd' => '12.5', 'member_amount_usd' => '0']]])
        ->assertOk()->assertJsonPath('data.period', 'weekly');

    expect(fsl_row($a->id))->toMatchArray(['amount_usd' => '12.50', 'member_amount_usd' => '0.00'])
        ->and(fsl_row($b->id)['amount_usd'])->toBe('9.00')
        ->and(AiAssistantSetting::query()->firstOrFail()->spend_period_function->value)->toBe('weekly');
});

it('takes the two amounts as independent and an empty one as no limit', function () {
    $function = BusinessFunction::factory()->create();
    $this->putJson(FUNCTIONS_URL, ['period' => 'monthly', 'items' => [['id' => $function->id, 'amount_usd' => '10', 'member_amount_usd' => null]]])->assertOk();
    expect(fsl_row($function->id))->toMatchArray(['amount_usd' => '10.00', 'member_amount_usd' => null]);

    $this->putJson(FUNCTIONS_URL, ['period' => 'monthly', 'items' => [['id' => $function->id, 'amount_usd' => '', 'member_amount_usd' => '3']]])->assertOk();
    expect(fsl_row($function->id))->toMatchArray(['amount_usd' => null, 'member_amount_usd' => '3.00']);
});

it('refuses what is not valid and changes nothing, even for the valid rows sent with it', function (callable $payload, string $field) {
    $good = BusinessFunction::factory()->create();
    $inactive = BusinessFunction::factory()->inactive()->create();

    $this->putJson(FUNCTIONS_URL, $payload($good, $inactive))->assertUnprocessable()->assertJsonValidationErrors($field);

    expect(AiSpendLimit::query()->count())->toBe(0)
        ->and(AiAssistantSetting::query()->count())->toBeLessThanOrEqual(1);
    expect(AiAssistantSetting::query()->first()?->spend_period_function?->value ?? 'monthly')->toBe('monthly');
})->with([
    'a function that is not active' => [fn ($good, $inactive) => ['period' => 'daily', 'items' => [fsl_item($good), fsl_item($inactive)]], 'items.1.id'],
    'an unknown function' => [fn ($good) => ['period' => 'daily', 'items' => [fsl_item($good), fsl_item((object) ['id' => 999999])]], 'items.1.id'],
    'the same function twice' => [fn ($good) => ['period' => 'daily', 'items' => [fsl_item($good), fsl_item($good)]], 'items.1.id'],
    'a negative amount' => [fn ($good) => ['period' => 'daily', 'items' => [fsl_item($good, '-1')]], 'items.0.amount_usd'],
    'three decimals' => [fn ($good) => ['period' => 'daily', 'items' => [fsl_item($good, '1', '1.005')]], 'items.0.member_amount_usd'],
    'over the maximum' => [fn ($good) => ['period' => 'daily', 'items' => [fsl_item($good, '10000000000')]], 'items.0.amount_usd'],
    'a missing amount key' => [fn ($good) => ['period' => 'daily', 'items' => [['id' => $good->id, 'amount_usd' => '1']]], 'items.0.member_amount_usd'],
    'an unknown period' => [fn ($good) => ['period' => 'yearly', 'items' => [fsl_item($good)]], 'period'],
]);

function fsl_item(object $function, ?string $amount = '1', ?string $member = '1'): array
{
    return ['id' => $function->id, 'amount_usd' => $amount, 'member_amount_usd' => $member];
}

it('resets one function only, keeps the ledger and the next automatic reset, and says who and when', function () {
    [$a, $b] = BusinessFunction::factory()->count(2)->create();
    [$ua, $ub] = User::factory()->count(2)->create();
    $a->users()->attach($ua->id);
    $b->users()->attach($ub->id);
    fsl_spend($ua, '2');
    fsl_spend($ub, '4');
    $next = fsl_row($a->id)['next_reset_at'] ?? $this->getJson(FUNCTIONS_URL)->json('data.next_reset_at');

    $this->travelTo(now()->addHour());
    $reset = $this->postJson(FUNCTIONS_URL."/{$a->id}/reset")->assertOk()->json('data');

    expect($reset['id'])->toBe($a->id)
        ->and($reset['spent_usd'])->toBe('0.000000000000')
        ->and($reset['reset_by'])->toBe(['id' => $this->admin->id, 'name' => 'Ada Admin'])
        ->and($reset['reset_at'])->toBe(now()->utc()->toIso8601String())
        ->and(fsl_row($b->id)['spent_usd'])->toBe('4.000000000000')
        ->and($this->getJson(FUNCTIONS_URL)->json('data.next_reset_at'))->toBe($next)
        ->and(AiCostEntry::query()->sum('cost_usd'))->toEqual('6.000000000000');
});

it('lets the next message of a person of the reset function go through', function () {
    $function = BusinessFunction::factory()->create();
    $user = User::factory()->create();
    $function->users()->attach($user->id);
    AiSpendLimit::query()->create(['business_function_id' => $function->id, 'amount_usd' => '2']);
    fsl_spend($user, '2');
    $refused = fn () => rescue(fn () => app(AiSpendLedger::class)->reserve(aic_turn_message($user), 1000, 500, aic_prices()) && false, true);
    expect($refused())->toBeTrue();

    $this->travelTo(now()->addMinute());
    $this->postJson(FUNCTIONS_URL."/{$function->id}/reset")->assertOk();
    AiSpendLimit::query()->update(['amount_usd' => '3']);

    expect($refused())->toBeFalse();
});

it('refuses to reset a function that is not active', function () {
    $function = BusinessFunction::factory()->inactive()->create();

    $this->postJson(FUNCTIONS_URL."/{$function->id}/reset")->assertUnprocessable();
    expect(AiSpendLimit::query()->count())->toBe(0);
});

it('drops the row with its function and applies no limit once the function is not active', function () {
    $function = BusinessFunction::factory()->create();
    AiSpendLimit::query()->create(['business_function_id' => $function->id, 'amount_usd' => '1']);

    $function->update(['is_active' => false]);
    expect(array_column($this->getJson(FUNCTIONS_URL)->json('data.items'), 'id'))->not->toContain($function->id);

    $function->delete();
    expect(AiSpendLimit::query()->count())->toBe(0);
});

it('writes the changes and the resets in the activity log with the limit as subject', function () {
    $function = BusinessFunction::factory()->create();

    $this->putJson(FUNCTIONS_URL, ['period' => 'daily', 'items' => [fsl_item($function, '8', '2')]])->assertOk();
    $this->postJson(FUNCTIONS_URL."/{$function->id}/reset")->assertOk();

    $rows = Activity::query()->where('subject_type', 'ai_spend_limit')->orderBy('id')->get();
    $settings = Activity::query()->where('subject_type', 'ai_assistant_setting')->where('event', 'updated')->first();

    expect($rows)->toHaveCount(2)
        ->and($rows->pluck('causer_id')->unique()->all())->toBe([$this->admin->id])
        ->and($rows->first()->properties['attributes'])->toMatchArray(['amount_usd' => '8.00', 'member_amount_usd' => '2.00'])
        ->and($rows->last()->properties['attributes'])->toHaveKeys(['reset_at', 'reset_by_id'])
        ->and($settings->properties['old']['spend_period_function'])->toBe('monthly');
});

it('takes amounts as JSON numbers and ids as strings, never a 500', function () {
    $function = BusinessFunction::factory()->create();

    $this->putJson(FUNCTIONS_URL, ['period' => 'monthly', 'items' => [['id' => (string) $function->id, 'amount_usd' => 2.5, 'member_amount_usd' => 1]]])->assertOk();

    expect(fsl_row($function->id))->toMatchArray(['amount_usd' => '2.50', 'member_amount_usd' => '1.00']);
});
