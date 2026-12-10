<?php

use App\Models\AiAssistantSetting;
use App\Models\AiCostEntry;
use App\Models\User;
use App\Services\AiAssistant\Costs\AiSpendSubject;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

// spec 0458, ticket 02: the company-wide limit, its period and its reset

const COMPANY_URL = '/api/ai-assistant/spend-limits/company';

beforeEach(function () {
    $this->admin = ais_super_admin();
    Sanctum::actingAs($this->admin);
});

/** A cost of the company, registered now. */
function csl_cost(string $cost): void
{
    AiCostEntry::query()->create([
        'user_id' => User::factory()->create()->id, 'model_id' => 'acme/model', 'input_tokens' => 1, 'output_tokens' => 1,
        'cached_tokens' => 0, 'reasoning_tokens' => 0, 'cost_usd' => $cost, 'reserved_usd' => $cost, 'incurred_on' => now()->toDateString(),
    ]);
}

it('answers 401 without a token and 403 to who is not super-admin, on the three routes', function () {
    app('auth')->forgetGuards();
    $this->getJson(COMPANY_URL)->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());
    $this->getJson(COMPANY_URL)->assertForbidden();
    $this->putJson(COMPANY_URL, ['period' => 'daily', 'amount_usd' => '1'])->assertForbidden();
    $this->postJson(COMPANY_URL.'/reset')->assertForbidden();
    expect(AiAssistantSetting::query()->count())->toBe(0);
});

it('reads the limit, its period, what was spent in it and when it resets', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00', 'Europe/Rome'));
    app(AiAssistantSettingsService::class)->current()->update(['spend_cap_total_usd' => '50.00']);
    csl_cost('1.5');

    $data = $this->getJson(COMPANY_URL)->assertOk()->json('data');

    expect($data)->toBe([
        'period' => 'monthly',
        'period_started_at' => '2026-11-30T23:00:00+00:00',
        'next_reset_at' => '2026-12-31T23:00:00+00:00',
        'amount_usd' => '50.00',
        'spent_usd' => '1.500000000000',
        'reset_at' => null,
        'reset_by' => null,
    ]);
});

it('saves period and amount together and answers the reading', function () {
    $this->putJson(COMPANY_URL, ['period' => 'weekly', 'amount_usd' => '12.5'])->assertOk()
        ->assertJsonPath('data.period', 'weekly')
        ->assertJsonPath('data.amount_usd', '12.50');

    $this->getJson(COMPANY_URL)->assertOk()->assertJsonPath('data.period', 'weekly')->assertJsonPath('data.amount_usd', '12.50');
});

it('takes an empty amount as no limit and zero as a limit', function () {
    $this->putJson(COMPANY_URL, ['period' => 'daily', 'amount_usd' => null])->assertOk()->assertJsonPath('data.amount_usd', null);
    $this->putJson(COMPANY_URL, ['period' => 'daily', 'amount_usd' => ''])->assertOk()->assertJsonPath('data.amount_usd', null);
    $this->putJson(COMPANY_URL, ['period' => 'daily', 'amount_usd' => '0'])->assertOk()->assertJsonPath('data.amount_usd', '0.00');
});

it('refuses an amount or a period that is not valid and changes nothing', function (array $payload, string $field) {
    app(AiAssistantSettingsService::class)->current()->update(['spend_cap_total_usd' => '20.00']);

    $this->putJson(COMPANY_URL, $payload)->assertUnprocessable()->assertJsonValidationErrors($field);

    $row = AiAssistantSetting::query()->firstOrFail();
    expect($row->spend_cap_total_usd)->toBe('20.00')->and($row->spend_period_total->value)->toBe('monthly');
})->with([
    'negative' => [['period' => 'daily', 'amount_usd' => '-1'], 'amount_usd'],
    'text' => [['period' => 'daily', 'amount_usd' => 'many'], 'amount_usd'],
    'three decimals' => [['period' => 'daily', 'amount_usd' => '1.005'], 'amount_usd'],
    'over the maximum' => [['period' => 'daily', 'amount_usd' => '10000000000'], 'amount_usd'],
    'unknown period' => [['period' => 'yearly', 'amount_usd' => '1'], 'period'],
    'missing period' => [['amount_usd' => '1'], 'period'],
]);

it('resets the spent amount of the company from now, keeps the ledger and the next automatic reset, and says who and when', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00', 'Europe/Rome'));
    app(AiAssistantSettingsService::class)->current()->update(['spend_cap_total_usd' => '5.00']);
    csl_cost('4');
    $nextReset = $this->getJson(COMPANY_URL)->json('data.next_reset_at');

    $this->travelTo(now()->addHour());
    $data = $this->postJson(COMPANY_URL.'/reset')->assertOk()->json('data');

    expect($data['spent_usd'])->toBe('0.000000000000')
        ->and($data['reset_by'])->toBe(['id' => $this->admin->id, 'name' => 'Ada Admin'])
        ->and($data['reset_at'])->toBe(now()->utc()->toIso8601String())
        ->and($data['next_reset_at'])->toBe($nextReset)
        ->and(AiCostEntry::query()->sum('cost_usd'))->toEqual('4.000000000000')
        ->and(aic_spent(AiSpendSubject::company()))->toBe('0.000000000000');
});

it('writes the changes and the resets in the activity log with the values before and after', function () {
    $this->putJson(COMPANY_URL, ['period' => 'daily', 'amount_usd' => '7'])->assertOk();
    $this->postJson(COMPANY_URL.'/reset')->assertOk();

    $rows = Activity::query()->where('subject_type', 'ai_assistant_setting')->where('event', 'updated')->orderBy('id')->get();

    expect($rows->pluck('causer_id')->unique()->all())->toBe([$this->admin->id])
        ->and($rows->first()->properties['attributes']['spend_cap_total_usd'])->toBe('7.00')
        ->and($rows->first()->properties['old']['spend_period_total'])->toBe('monthly')
        ->and($rows->last()->properties['attributes'])->toHaveKeys(['spend_total_reset_at', 'spend_total_reset_by_id']);
});

it('shows the period of the company on the costs page, with the spent amount of that period', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00', 'Europe/Rome'));
    $this->putJson(COMPANY_URL, ['period' => 'daily', 'amount_usd' => '9'])->assertOk();
    $yesterday = AiCostEntry::query()->create([
        'user_id' => User::factory()->create()->id, 'model_id' => 'acme/model', 'input_tokens' => 1, 'output_tokens' => 1,
        'cached_tokens' => 0, 'reasoning_tokens' => 0, 'cost_usd' => '3', 'reserved_usd' => '3', 'incurred_on' => '2026-12-09',
    ]);
    $yesterday->forceFill(['created_at' => now()->subDay()])->save();
    csl_cost('2');

    $caps = $this->getJson('/api/ai-assistant/costs')->assertOk()->json('data.caps');

    expect($caps['period'])->toBe('daily')->and($caps['spent_total_usd'])->toBe('2.000000000000')
        ->and($caps['spend_cap_total_usd'])->toBe('9.000000000000');
});

it('no longer accepts or returns the company amount in the general section', function () {
    $this->putJson('/api/ai-assistant/settings/general', ['spend_cap_total_usd' => '99'])->assertOk()
        ->assertJsonMissingPath('data.sections.general.spend_cap_total_usd');

    expect(AiAssistantSetting::query()->firstOrFail()->spend_cap_total_usd)->not->toBe('99.00');
});

it('takes the amount as a JSON number, never a 500', function () {
    $this->putJson(COMPANY_URL, ['period' => 'daily', 'amount_usd' => 2.5])->assertOk()->assertJsonPath('data.amount_usd', '2.50');
});
