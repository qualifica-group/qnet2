<?php

use App\Enums\AiSpendPeriod;
use App\Models\AiAssistantSetting;
use App\Models\AiTurn;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

// spec 0458: the migrations keep the amounts in force and the cost ledger, forwards and backwards

function asmg_migration(string $name): Migration
{
    return require database_path("migrations/2027_01_15_{$name}.php");
}

it('keeps the saved amounts in force after the update and starts every period as monthly', function () {
    $setting = app(AiAssistantSettingsService::class)->current();
    $setting->update(['spend_cap_person_usd' => '7.50', 'spend_cap_total_usd' => '120.00', 'spend_period_person' => AiSpendPeriod::Daily]);
    $periods = asmg_migration('100000_add_spend_periods_to_ai_assistant_settings');

    $periods->down();
    $periods->up();

    $row = AiAssistantSetting::query()->findOrFail($setting->id);
    expect($row->spend_cap_person_usd)->toBe('7.50')->and($row->spend_cap_total_usd)->toBe('120.00')
        ->and([$row->spend_period_total, $row->spend_period_function, $row->spend_period_person])->each->toBe(AiSpendPeriod::Monthly)
        ->and($row->spend_total_reset_at)->toBeNull();
});

it('goes back without losing the cost ledger and rebuilds the month counters of the old code from it', function () {
    $entry = fn (int $user, string $cost, string $at) => DB::table('ai_cost_entries')->insert([
        'user_id' => $user, 'model_id' => 'acme/model', 'cost_usd' => $cost, 'reserved_usd' => $cost,
        'incurred_on' => substr($at, 0, 10), 'created_at' => $at, 'updated_at' => $at,
    ]);
    $entry(7, '1.5', now()->startOfMonth()->addHour()->toDateTimeString());
    $entry(7, '0.25', now()->startOfMonth()->addHours(2)->toDateTimeString());
    $entry(8, '2', now()->startOfMonth()->addHours(3)->toDateTimeString());
    $entry(8, '50', now()->subYear()->toDateTimeString());
    $counters = asmg_migration('100003_drop_ai_spend_counters');

    expect(Schema::hasTable('ai_spend_counters'))->toBeFalse();
    $counters->down();

    expect(DB::table('ai_cost_entries')->count())->toBe(4)
        ->and(DB::table('ai_spend_counters')->orderBy('user_id')->pluck('spent_usd', 'user_id')->map(fn ($v) => (float) $v)->all())
        ->toBe([0 => 3.75, 7 => 1.75, 8 => 2.0])
        ->and(Schema::hasColumn('ai_cost_reservations', 'period'))->toBeTrue();

    $counters->up();

    expect(DB::table('ai_cost_entries')->count())->toBe(4)->and(Schema::hasTable('ai_spend_counters'))->toBeFalse();
});

it('drops the new tables and indexes on the way back and creates them again', function () {
    $limits = asmg_migration('100001_create_ai_spend_limits_table');
    $indexes = asmg_migration('100002_add_spend_indexes_to_ai_cost_tables');

    $limits->down();
    $indexes->down();
    expect(Schema::hasTable('ai_spend_limits'))->toBeFalse();

    $limits->up();
    $indexes->up();
    expect(Schema::hasTable('ai_spend_limits'))->toBeTrue()
        ->and(Schema::hasIndex('ai_cost_entries', ['user_id', 'created_at', 'cost_usd']))->toBeTrue();
});

it('turns the two newer limit codes of the turns into codes the old code knows when it goes back', function () {
    $codes = ['limit_function', 'limit_blocked', 'limit_total'];
    foreach ($codes as $code) {
        AiTurn::factory()->create(['error_code' => $code]);
    }

    (require database_path('migrations/2027_01_16_100000_add_limit_to_ai_turns.php'))->down();

    expect(DB::table('ai_turns')->orderBy('id')->pluck('error_code')->all())->toBe(['limit_total', 'limit_person', 'limit_total']);
});
