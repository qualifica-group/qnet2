<?php

use App\Enums\AiService;
use App\Models\AiDirectModelPrice;
use App\Models\AiFallbackModel;
use App\Models\AiServiceCredential;
use App\Models\User;
use App\Services\AiAssistant\Credentials\AiServiceCredentialService;
use App\Services\AiAssistant\Fallback\FallbackChainService;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use App\Services\AiAssistant\Settings\AiOperatingParameterRules;
use App\Services\AiAssistant\Settings\AiOperatingParameters;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use App\Services\AiAssistant\Settings\AiWritePolicy;
use App\Services\AiAssistant\Settings\Sections\AiSettingsSections;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

require_once __DIR__.'/../Anthropic/AnthropicTestHelpers.php';

uses(RefreshDatabase::class);

// Second round of the judge on the settings backend (concurrency, keys, direct prices, fallbacks, parameters).

beforeEach(function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());
});

function jr2_direct_active(): void
{
    config()->set('ai-assistant.anthropic.base_url', 'https://anthropic.test');
    AiServiceCredential::query()->create(['service' => 'anthropic', 'api_key' => ANTHROPIC_TEST_KEY]);
    anthropic_fake([]);
    AiDirectModelPrice::query()->create(['service' => AiService::Anthropic, 'model_id' => 'claude-opus-5-5', 'input_usd_per_million' => '3', 'output_usd_per_million' => '15']);
    app(AiAssistantSettingsService::class)->current()->update(['service' => 'anthropic', 'model_id' => 'claude-opus-5-5']);
}

it('reads the settings row with a lock inside the transaction of every section save (A3-2, B2-1, B3-2, B4-1, B5-3)', function () {
    // SQLite ignores FOR UPDATE: the grammar marks the lock with a comment so the statement can be seen
    $connection = DB::connection();
    $original = $connection->getQueryGrammar();
    $connection->setQueryGrammar(new class($connection) extends SQLiteGrammar
    {
        protected function compileLock($query, $value)
        {
            return $value ? ' /* lock */' : '';
        }
    });
    $locked = [];
    DB::listen(function ($query) use (&$locked): void {
        if (str_contains($query->sql, '/* lock */') && str_contains($query->sql, '"ai_assistant_settings"')) {
            $locked[] = DB::transactionLevel();
        }
    });

    $admin = User::query()->latest('id')->firstOrFail();
    app(AiAssistantSettingsService::class)->saveSection(app(AiSettingsSections::class)->find('chain'), ['positions' => [['model_id' => 'deepseek/deepseek-v4-flash-0731']]], $admin);
    $connection->setQueryGrammar($original);

    expect($locked)->not->toBe([])->and($locked[0])->toBeGreaterThan(0);
});

it('does not rewrite the reserve rows when the same list is saved again (A3-6, B2-6)', function () {
    $list = ['positions' => [['model_id' => 'deepseek/deepseek-v4-flash-0731'], ['model_id' => 'acme/text-pro'], ['model_id' => 'acme/vision']]];
    $this->putJson('/api/ai-assistant/settings/chain', $list)->assertOk();
    $ids = AiFallbackModel::query()->orderBy('position')->pluck('id')->all();

    $this->putJson('/api/ai-assistant/settings/chain', $list)->assertOk();

    expect(AiFallbackModel::query()->orderBy('position')->pluck('id')->all())->toBe($ids);
});

it('refuses a JSON object where a list is expected (B1-1)', function () {
    $this->putJson('/api/ai-assistant/settings/chain', ['positions' => ['first' => ['model_id' => 'acme/text-pro']]])->assertUnprocessable()->assertJsonValidationErrors(['positions']);
    $this->putJson('/api/ai-assistant/settings/service', ['direct_prices' => ['x' => ['service' => 'anthropic', 'model_id' => 'm', 'prices' => ['input' => '1', 'output' => '2']]]])
        ->assertUnprocessable()->assertJsonValidationErrors(['direct_prices']);
});

it('refuses a key too short to be shown by its last four characters (B1-3)', function () {
    $this->putJson('/api/ai-assistant/service-keys/anthropic', ['api_key' => 'abcd'])->assertUnprocessable()->assertJsonValidationErrors(['api_key']);

    expect(AiServiceCredential::query()->where('service', 'anthropic')->exists())->toBeFalse();
});

it('refuses a top-level key of the write policy it does not know (B1-2)', function () {
    $this->putJson('/api/ai-assistant/settings/writes', [...(new AiWritePolicy)->toArray(), 'extra' => 1])->assertUnprocessable()->assertJsonValidationErrors(['extra']);
});

it('counts a rejection only for the key it was answered to, also when the key changes without a forget (B2-2)', function () {
    $service = app(AiServiceCredentialService::class);
    $service->markRejected(AiService::OpenRouter, $service->fingerprint(AiService::OpenRouter));
    expect($service->isRejected(AiService::OpenRouter))->toBeTrue();

    AiServiceCredential::query()->where('service', 'openrouter')->first()->update(['api_key' => 'sk-or-replaced-1234']);

    expect($service->isRejected(AiService::OpenRouter))->toBeFalse();
});

it('keeps the rejection flag when the save of the key is rolled back (B2-3)', function () {
    $service = app(AiServiceCredentialService::class);
    $service->markRejected(AiService::OpenRouter, $service->fingerprint(AiService::OpenRouter));

    try {
        DB::transaction(function () use ($service): void {
            $service->apply(['openrouter' => 'sk-or-rolled-back-1'], [], null);
            throw new RuntimeException('later step failed');
        });
    } catch (RuntimeException) {
    }

    expect($service->isRejected(AiService::OpenRouter))->toBeTrue();
});

it('does not flag a key that is missing as rejected (B2-4)', function () {
    $service = app(AiServiceCredentialService::class);
    $service->markRejected(AiService::Anthropic, null);

    expect(Cache::get('ai-assistant:key-rejected:anthropic'))->toBeNull()->and($service->isRejected(AiService::Anthropic))->toBeFalse();
});

it('refuses a price list that drops the price of the main model in use, and keeps the saved prices (B3-3)', function () {
    jr2_direct_active();

    $this->putJson('/api/ai-assistant/settings/service', ['direct_prices' => []])->assertUnprocessable()->assertJsonValidationErrors(['direct_prices']);

    expect(AiDirectModelPrice::query()->count())->toBe(1);
});

it('refuses a price list that drops the price of a reserve in use (B3-3)', function () {
    jr2_direct_active();
    AiDirectModelPrice::query()->create(['service' => AiService::Anthropic, 'model_id' => 'claude-haiku-4-5', 'input_usd_per_million' => '1', 'output_usd_per_million' => '5']);
    app(FallbackChainService::class)->replace(['claude-haiku-4-5']);

    $this->putJson('/api/ai-assistant/settings/service', ['direct_prices' => [
        ['service' => 'anthropic', 'model_id' => 'claude-opus-5-5', 'prices' => ['input' => '3', 'output' => '15']],
    ]])->assertUnprocessable()->assertJsonValidationErrors(['direct_prices']);

    expect(AiDirectModelPrice::query()->count())->toBe(2);
});

it('lets the chain be replaced by one valid model when the main model left the catalog (B3-4)', function () {
    app(FallbackChainService::class)->replace(['acme/text-pro']);
    app(AiAssistantSettingsService::class)->current()->update(['model_id' => 'retired/model']);

    $this->putJson('/api/ai-assistant/settings/chain', ['positions' => [['model_id' => 'acme/text-pro']]])->assertOk();

    expect(AiFallbackModel::query()->count())->toBe(0)
        ->and(app(AiAssistantSettingsService::class)->current()->model_id)->toBe('acme/text-pro');
});

it('refuses prices of the same model id that differ only by case, with a 422 (B3-7)', function () {
    $price = ['input' => '3', 'output' => '15'];

    $this->putJson('/api/ai-assistant/settings/service', ['direct_prices' => [
        ['service' => 'anthropic', 'model_id' => 'Claude-X', 'prices' => $price],
        ['service' => 'anthropic', 'model_id' => 'claude-x', 'prices' => $price],
    ]])->assertUnprocessable();
});

it('changes only the price rows that differ when a list is saved again, and logs only that (B3-8)', function () {
    $row = fn (string $id, string $input) => ['service' => 'anthropic', 'model_id' => $id, 'prices' => ['input' => $input, 'output' => '15']];
    $this->putJson('/api/ai-assistant/settings/service', ['direct_prices' => [$row('claude-a', '3'), $row('claude-b', '1')]])->assertOk();
    $ids = AiDirectModelPrice::query()->orderBy('model_id')->pluck('id', 'model_id')->all();
    $logged = Activity::query()->count();

    $this->putJson('/api/ai-assistant/settings/service', ['direct_prices' => [$row('claude-a', '3'), $row('claude-b', '2')]])->assertOk();

    expect(AiDirectModelPrice::query()->orderBy('model_id')->pluck('id', 'model_id')->all())->toBe($ids)
        ->and(AiDirectModelPrice::query()->where('model_id', 'claude-b')->value('input_usd_per_million'))->toEqual('2.000000')
        ->and(Activity::query()->count())->toBe($logged + 1);
});

it('answers 503, not 422, when the catalog is down while the chain is saved (B4-4)', function () {
    Http::swap(new Factory);
    Http::fake(['openrouter.test/api/v1/*' => Http::response('down', 500)]);
    Cache::flush();

    $this->putJson('/api/ai-assistant/settings/chain', ['positions' => [['model_id' => 'deepseek/deepseek-v4-flash-0731', 'reasoning_effort' => 'high']]])->assertStatus(503);
});

it('refuses a chain whose reservation would expire before the model timeout (B5-1)', function () {
    $parameters = new AiOperatingParameters(['costs.reservation_ttl_minutes' => 5, 'timeout_seconds' => 400]);

    expect(AiOperatingParameterRules::violations($parameters, 1, null, null))
        ->toHaveKey('costs.reservation_ttl_minutes');
    expect(AiOperatingParameterRules::violations(new AiOperatingParameters(['costs.reservation_ttl_minutes' => 5, 'timeout_seconds' => 200]), 1, null, null))
        ->not->toHaveKey('costs.reservation_ttl_minutes');
});

it('refuses a preview life that is not positive (B5-2)', function () {
    $parameters = new AiOperatingParameters(['agent.preview_ttl_seconds' => 60, 'agent.preview_margin_seconds' => 60]);

    expect(AiOperatingParameterRules::violations($parameters, 1, null, null))->toHaveKey('agent.preview_margin_seconds');
});

it('does not store a value equal to the default (B5-4)', function () {
    app(AiOperatingParametersService::class)->save(['agent.max_tool_calls' => 12, 'agent.max_turn_seconds' => 500]);

    expect(app(AiOperatingParametersService::class)->current()->overrides())->toBe(['agent.max_turn_seconds' => 500]);
});
