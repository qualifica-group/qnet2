<?php

use App\Models\AiAssistantSetting;
use App\Models\AiCostEntry;
use App\Models\AiSpendLimit;
use App\Models\BusinessFunction;
use App\Models\User;
use App\Services\AiAssistant\Costs\AiSpendSubject;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

// spec 0458, ticket 04: the general limit for each person, the own limit of a person and the reset of one person

const USERS_LIMITS_URL = '/api/ai-assistant/spend-limits/users';

beforeEach(function () {
    $this->admin = ais_super_admin();
    Sanctum::actingAs($this->admin);
    app(AiAssistantSettingsService::class)->current()->update(['spend_cap_person_usd' => '5.00']);
});

function usl_person(string $name, bool $active = true): User
{
    return User::factory()->create(['name' => $name, 'is_active' => $active]);
}

function usl_function(string $name, ?string $memberAmount, User ...$members): BusinessFunction
{
    $function = BusinessFunction::factory()->create(['name' => $name]);
    $function->users()->attach(array_map(fn (User $user): int => $user->id, $members));
    AiSpendLimit::query()->create(['business_function_id' => $function->id, 'member_amount_usd' => $memberAmount]);

    return $function;
}

function usl_item(array $items, User $user): array
{
    return collect($items)->firstWhere('id', $user->id);
}

function usl_cost(User $user, string $cost): void
{
    AiCostEntry::query()->create([
        'user_id' => $user->id, 'model_id' => 'acme/model', 'input_tokens' => 1, 'output_tokens' => 1,
        'cached_tokens' => 0, 'reasoning_tokens' => 0, 'cost_usd' => $cost, 'reserved_usd' => $cost, 'incurred_on' => now()->toDateString(),
    ]);
}

it('answers 401 without a token and 403 to who is not super-admin, on the three routes', function () {
    $anna = usl_person('Anna');
    app('auth')->forgetGuards();
    $this->getJson(USERS_LIMITS_URL)->assertUnauthorized();

    Sanctum::actingAs($anna);
    $this->getJson(USERS_LIMITS_URL)->assertForbidden();
    $this->putJson(USERS_LIMITS_URL, ['period' => 'daily', 'default_amount_usd' => '1', 'items' => [['id' => $anna->id, 'amount_usd' => '1']]])->assertForbidden();
    $this->postJson(USERS_LIMITS_URL."/{$anna->id}/reset")->assertForbidden();
    expect(AiSpendLimit::query()->count())->toBe(0);
});

it('lists the active people by name, technical users out, with the functions, the limit in force and its origin', function () {
    $anna = usl_person('Anna');
    $bruno = usl_person('Bruno');
    $carla = usl_person('Carla');
    $dario = usl_person('Dario');
    usl_person('Elena', false);
    usl_person('Tecnico')->forceFill(['is_service_account' => true])->save();
    usl_function('Vendite', '8.00', $bruno, $carla);
    usl_function('Acquisti', '12.00', $carla);
    usl_function('Spenta', '99.00', $carla)->update(['is_active' => false]);
    AiSpendLimit::query()->create(['user_id' => $anna->id, 'amount_usd' => '0.00']);
    AiSpendLimit::query()->create(['user_id' => $carla->id, 'amount_usd' => null]);

    $data = $this->getJson(USERS_LIMITS_URL)->assertOk()->json('data');
    $items = $data['items'];

    expect($data['period'])->toBe('monthly')->and($data['default_amount_usd'])->toBe('5.00')
        ->and(array_column($items, 'name'))->toBe([$this->admin->name, 'Anna', 'Bruno', 'Carla', 'Dario'])
        ->and(usl_item($items, $anna)['effective'])->toBe(['amount_usd' => '0.00', 'source' => 'own', 'function' => null])
        ->and(usl_item($items, $anna)['amount_usd'])->toBe('0.00')
        ->and(usl_item($items, $bruno)['effective'])->toBe(['amount_usd' => '8.00', 'source' => 'function', 'function' => ['id' => BusinessFunction::query()->where('name', 'Vendite')->value('id'), 'name' => 'Vendite']])
        ->and(usl_item($items, $carla)['effective']['amount_usd'])->toBe('12.00')
        ->and(usl_item($items, $carla)['effective']['function']['name'])->toBe('Acquisti')
        ->and(array_column(usl_item($items, $carla)['functions'], 'name'))->toBe(['Acquisti', 'Vendite'])
        ->and(usl_item($items, $dario)['effective'])->toBe(['amount_usd' => '5.00', 'source' => 'default', 'function' => null])
        ->and(usl_item($items, $dario)['amount_usd'])->toBeNull();
});

it('has no limit in force when there is no own, function or general amount', function () {
    AiAssistantSetting::query()->update(['spend_cap_person_usd' => null]);
    $anna = usl_person('Anna');

    $item = usl_item($this->getJson(USERS_LIMITS_URL)->assertOk()->json('data.items'), $anna);

    expect($item['effective'])->toBe(['amount_usd' => null, 'source' => null, 'function' => null]);
});

it('reads the spent amount of each person from the ledger, from their own reset', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00', 'Europe/Rome'));
    $anna = usl_person('Anna');
    $bruno = usl_person('Bruno');
    usl_cost($anna, '2');
    usl_cost($bruno, '3');
    $this->travelTo(now()->addMinute());
    $this->postJson(USERS_LIMITS_URL."/{$anna->id}/reset")->assertOk();
    $this->travelTo(now()->addMinute());
    usl_cost($anna, '0.5');

    $items = $this->getJson(USERS_LIMITS_URL)->assertOk()->json('data.items');

    expect(usl_item($items, $anna)['spent_usd'])->toBe('0.500000000000')
        ->and(usl_item($items, $anna)['spent_usd'])->toBe(aic_spent(AiSpendSubject::person($anna->id)))
        ->and(usl_item($items, $bruno)['spent_usd'])->toBe('3.000000000000')
        ->and(usl_item($items, $anna)['reset_by'])->toBe(['id' => $this->admin->id, 'name' => $this->admin->name]);
});

it('runs the same number of queries with 200 people as with 3', function () {
    $this->getJson(USERS_LIMITS_URL)->assertOk(); // the first call loads the permissions of the admin
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(USERS_LIMITS_URL)->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $queries;
    };
    $function = BusinessFunction::factory()->create();
    AiSpendLimit::query()->create(['business_function_id' => $function->id, 'member_amount_usd' => '4.00']);
    foreach (range(1, 3) as $n) {
        $user = usl_person("P$n");
        $function->users()->attach($user->id);
        AiSpendLimit::query()->create(['user_id' => $user->id, 'amount_usd' => '1', 'reset_by_id' => $this->admin->id, 'reset_at' => now(), 'updated_by_id' => $this->admin->id]);
        usl_cost($user, '0.1');
    }
    $few = $count();

    foreach (range(4, 200) as $n) {
        $user = usl_person("P$n");
        $function->users()->attach($user->id);
        AiSpendLimit::query()->create(['user_id' => $user->id, 'amount_usd' => '1', 'reset_by_id' => $this->admin->id, 'reset_at' => now(), 'updated_by_id' => $this->admin->id]);
        usl_cost($user, '0.1');
    }

    expect($count())->toBe($few);
});

it('saves the period, the general amount and only the rows sent, and answers the whole reading', function () {
    $anna = usl_person('Anna');
    $bruno = usl_person('Bruno');

    $this->putJson(USERS_LIMITS_URL, ['period' => 'weekly', 'default_amount_usd' => '7.5', 'items' => [['id' => $anna->id, 'amount_usd' => '2']]])->assertOk()
        ->assertJsonPath('data.period', 'weekly')->assertJsonPath('data.default_amount_usd', '7.50');

    $items = $this->getJson(USERS_LIMITS_URL)->json('data.items');
    expect(usl_item($items, $anna)['effective'])->toBe(['amount_usd' => '2.00', 'source' => 'own', 'function' => null])
        ->and(usl_item($items, $anna)['updated_by'])->toBe(['id' => $this->admin->id, 'name' => $this->admin->name])
        ->and(usl_item($items, $bruno)['effective']['source'])->toBe('default')
        ->and(AiSpendLimit::query()->count())->toBe(1);
});

it('takes an empty amount as no own limit and keeps the row, and zero as blocked', function () {
    $anna = usl_person('Anna');
    $payload = fn (?string $amount) => ['period' => 'monthly', 'default_amount_usd' => '5', 'items' => [['id' => $anna->id, 'amount_usd' => $amount]]];

    $this->putJson(USERS_LIMITS_URL, $payload('0'))->assertOk();
    expect(AiSpendLimit::query()->sole()->amount_usd)->toBe('0.00');

    $this->putJson(USERS_LIMITS_URL, $payload(''))->assertOk();
    $item = usl_item($this->getJson(USERS_LIMITS_URL)->json('data.items'), $anna);
    expect(AiSpendLimit::query()->count())->toBe(1)->and($item['effective']['source'])->toBe('default');
});

it('does not create a row for a person sent without a limit and without a row', function () {
    $anna = usl_person('Anna');

    $this->putJson(USERS_LIMITS_URL, ['period' => 'monthly', 'default_amount_usd' => '5', 'items' => [['id' => $anna->id, 'amount_usd' => null]]])->assertOk();

    expect(AiSpendLimit::query()->count())->toBe(0);
});

it('keeps the own limit when the person changes function', function () {
    $anna = usl_person('Anna');
    $this->putJson(USERS_LIMITS_URL, ['period' => 'monthly', 'default_amount_usd' => '5', 'items' => [['id' => $anna->id, 'amount_usd' => '3']]])->assertOk();
    usl_function('Vendite', '9.00', $anna);

    $item = usl_item($this->getJson(USERS_LIMITS_URL)->json('data.items'), $anna);

    expect($item['effective']['amount_usd'])->toBe('3.00')->and($item['effective']['source'])->toBe('own');
});

it('refuses with 422 and saves nothing: unknown, inactive or technical person, bad amount, bad period, repeated id', function (Closure $payload) {
    $anna = usl_person('Anna');
    $inactive = usl_person('Elena', false);
    $technical = usl_person('Tecnico');
    $technical->forceFill(['is_service_account' => true])->save();

    $this->putJson(USERS_LIMITS_URL, $payload($anna, $inactive, $technical))->assertUnprocessable();

    expect(AiSpendLimit::query()->count())->toBe(0)->and(AiAssistantSetting::query()->value('spend_cap_person_usd'))->toBe('5.00');
})->with([
    'unknown id' => [fn ($a) => ['period' => 'daily', 'default_amount_usd' => '9', 'items' => [['id' => $a->id, 'amount_usd' => '1'], ['id' => 99999, 'amount_usd' => '1']]]],
    'inactive' => [fn ($a, $i) => ['period' => 'daily', 'default_amount_usd' => '9', 'items' => [['id' => $a->id, 'amount_usd' => '1'], ['id' => $i->id, 'amount_usd' => '1']]]],
    'technical' => [fn ($a, $i, $t) => ['period' => 'daily', 'default_amount_usd' => '9', 'items' => [['id' => $t->id, 'amount_usd' => '1']]]],
    'negative own' => [fn ($a) => ['period' => 'daily', 'default_amount_usd' => '9', 'items' => [['id' => $a->id, 'amount_usd' => '-1']]]],
    'text own' => [fn ($a) => ['period' => 'daily', 'default_amount_usd' => '9', 'items' => [['id' => $a->id, 'amount_usd' => 'x']]]],
    'three decimals' => [fn ($a) => ['period' => 'daily', 'default_amount_usd' => '9.001', 'items' => []]],
    'bad period' => [fn ($a) => ['period' => 'yearly', 'default_amount_usd' => '9', 'items' => []]],
    'repeated id' => [fn ($a) => ['period' => 'daily', 'default_amount_usd' => '9', 'items' => [['id' => $a->id, 'amount_usd' => '1'], ['id' => $a->id, 'amount_usd' => '2']]]],
]);

it('resets only one person: the others and the company keep their spent amount, the ledger stays', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00', 'Europe/Rome'));
    $anna = usl_person('Anna');
    $bruno = usl_person('Bruno');
    usl_cost($anna, '2');
    usl_cost($bruno, '3');
    $before = $this->getJson(USERS_LIMITS_URL)->json('data.next_reset_at');
    $this->travelTo(now()->addHour());

    $row = $this->postJson(USERS_LIMITS_URL."/{$anna->id}/reset")->assertOk()->json('data');

    expect($row['id'])->toBe($anna->id)->and($row['spent_usd'])->toBe('0.000000000000')
        ->and($row['reset_at'])->toBe(now()->utc()->toIso8601String())
        ->and(aic_spent(AiSpendSubject::person($bruno->id)))->toBe('3.000000000000')
        ->and(aic_spent(AiSpendSubject::company()))->toBe('5.000000000000')
        ->and(AiCostEntry::query()->count())->toBe(2)
        ->and($this->getJson(USERS_LIMITS_URL)->json('data.next_reset_at'))->toBe($before);
});

it('refuses to reset an unknown or technical person (404) or an inactive one (422)', function () {
    $inactive = usl_person('Elena', false);
    $technical = usl_person('Tecnico');
    $technical->forceFill(['is_service_account' => true])->save();

    $this->postJson(USERS_LIMITS_URL.'/99999/reset')->assertNotFound();
    $this->postJson(USERS_LIMITS_URL."/{$inactive->id}/reset")->assertUnprocessable();
    $this->postJson(USERS_LIMITS_URL."/{$technical->id}/reset")->assertNotFound();
    expect(AiSpendLimit::query()->count())->toBe(0);
});

it('writes the changes and the resets with the limit as subject, and nothing in the history of the person', function () {
    $anna = usl_person('Anna');
    $before = Activity::query()->where('subject_type', 'user')->count();
    $body = fn (string $amount) => ['period' => 'monthly', 'default_amount_usd' => '5', 'items' => [['id' => $anna->id, 'amount_usd' => $amount]]];

    $this->putJson(USERS_LIMITS_URL, $body('2'))->assertOk();
    $this->putJson(USERS_LIMITS_URL, $body('3'))->assertOk();
    $this->postJson(USERS_LIMITS_URL."/{$anna->id}/reset")->assertOk();

    $rows = Activity::query()->where('subject_type', 'ai_spend_limit')->where('event', 'updated')->orderBy('id')->get();

    expect($rows)->toHaveCount(2)->and($rows->first()->causer_id)->toBe($this->admin->id)
        ->and($rows->first()->properties['old']['amount_usd'])->toBe('2.00')
        ->and($rows->first()->properties['attributes']['amount_usd'])->toBe('3.00')
        ->and($rows->last()->properties['attributes'])->toHaveKey('reset_at')
        ->and(Activity::query()->where('subject_type', 'user')->count())->toBe($before);
});

it('drops the row of a deleted person and keeps the row of a deactivated one', function () {
    $gone = usl_person('Gone');
    $idle = usl_person('Idle');
    AiSpendLimit::query()->create(['user_id' => $gone->id, 'amount_usd' => '1']);
    AiSpendLimit::query()->create(['user_id' => $idle->id, 'amount_usd' => '1']);

    $idle->update(['is_active' => false]);
    $gone->delete();

    expect(AiSpendLimit::query()->where('user_id', $idle->id)->exists())->toBeTrue()
        ->and(AiSpendLimit::query()->where('user_id', $gone->id)->exists())->toBeFalse();
});

it('no longer accepts or returns the amount for each person in the general section', function () {
    $this->putJson('/api/ai-assistant/settings/general', ['spend_cap_person_usd' => '99'])->assertOk()
        ->assertJsonMissingPath('data.sections.general.spend_cap_person_usd');

    expect(AiAssistantSetting::query()->firstOrFail()->spend_cap_person_usd)->toBe('5.00');
});

it('takes amounts as JSON numbers and ids as strings, never a 500', function () {
    $anna = usl_person('Anna');

    $this->putJson(USERS_LIMITS_URL, ['period' => 'daily', 'default_amount_usd' => 3, 'items' => [['id' => (string) $anna->id, 'amount_usd' => 2.5]]])->assertOk();

    expect(usl_item($this->getJson(USERS_LIMITS_URL)->json('data.items'), $anna)['amount_usd'])->toBe('2.50');
});
