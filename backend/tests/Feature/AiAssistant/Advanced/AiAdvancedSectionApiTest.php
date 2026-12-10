<?php

use App\Jobs\AiAssistant\RunAiTurn;
use App\Models\AiAssistantSetting;
use App\Models\AiOperatingParameterSetting;
use App\Models\User;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use App\Services\AiAssistant\Settings\AiOperatingParameterCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

// Ticket 08, phase B: the "advanced" section of the settings page (spec 0456, ADR 0029).

function adv_put(array $body)
{
    return test()->putJson('/api/ai-assistant/settings/advanced', $body);
}

it('GET settings lists every definition with its value in force, and the two surfaces', function () {
    ais_fake_openrouter();
    config(['ai-assistant.floating_enabled' => true, 'ai-assistant.page_enabled' => false]);
    Sanctum::actingAs(ais_super_admin());

    $advanced = $this->getJson('/api/ai-assistant/settings')->assertOk()->json('data.sections.advanced');

    expect($advanced['parameters'])->toHaveCount(count(AiOperatingParameterCatalog::definitions()))
        ->and($advanced['parameters'][0])->toHaveKeys(['name', 'type', 'default', 'min', 'max', 'unit', 'group', 'value'])
        ->and($advanced['surfaces'])->toBe(['floating_enabled' => true, 'page_enabled' => false]);
});

it('saves a changed parameter, and null restores its default', function () {
    Sanctum::actingAs(ais_super_admin());

    adv_put(['parameters' => ['agent.max_tool_calls' => 20]])->assertOk();
    $saved = collect(adv_put(['parameters' => []])->assertOk()->json('data.sections.advanced.parameters'))->firstWhere('name', 'agent.max_tool_calls');
    expect($saved['value'])->toBe(20)->and($saved['default'])->toBe(12);

    adv_put(['parameters' => ['agent.max_tool_calls' => null]])->assertOk();
    expect(AiOperatingParameterSetting::query()->first()->values)->toBe([]);
});

it('refuses a value outside its range or an unknown name, with the error under that name and nothing saved', function () {
    Sanctum::actingAs(ais_super_admin());

    adv_put(['parameters' => ['agent.max_tool_calls' => 9999, 'no.such_parameter' => 1]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['agent.max_tool_calls', 'no.such_parameter']);

    expect(AiOperatingParameterSetting::query()->count())->toBe(0);
});

it('refuses a combination the queue cannot carry, under the parameter to change', function () {
    config(['queue.default' => 'database', 'queue.connections.database.retry_after' => 1900, 'ai-assistant.queue.process_timeout_seconds' => 900]);
    Sanctum::actingAs(ais_super_admin());

    adv_put(['parameters' => ['agent.max_turn_seconds' => 1500]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['agent.max_turn_seconds']);
});

it('saves the two surface switches and keeps them over the configuration', function () {
    config(['ai-assistant.floating_enabled' => false, 'ai-assistant.page_enabled' => false]);
    $admin = ais_super_admin();
    Sanctum::actingAs($admin);

    $surfaces = adv_put(['floating_enabled' => true, 'page_enabled' => false])->assertOk()->json('data.sections.advanced.surfaces');

    expect($surfaces)->toBe(['floating_enabled' => true, 'page_enabled' => false])
        ->and(AiAssistantSetting::query()->first()->updated_by_id)->toBe($admin->id);
});

it('answers 403 to anyone but the super-admin', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('ai-assistant.use'));
    Sanctum::actingAs($user);

    adv_put(['floating_enabled' => true])->assertForbidden();
    expect(AiAssistantSetting::query()->count())->toBe(0);
});

it('closes the API with 404 only while both saved switches are off, whatever the configuration says', function () {
    config(['ai-assistant.floating_enabled' => true, 'ai-assistant.page_enabled' => true]);
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('ai-assistant.use'));
    Sanctum::actingAs($user);
    app(AiAssistantSettingsService::class)->current();
    AiAssistantSetting::query()->update(['floating_enabled' => false, 'page_enabled' => false]);

    $this->getJson('/api/ai-assistant/conversations')->assertNotFound();
    $this->getJson('/api/ai-assistant/config')->assertOk()->assertJsonPath('data.floating_enabled', false)->assertJsonPath('data.page_enabled', false);

    AiAssistantSetting::query()->update(['page_enabled' => true]);
    $this->getJson('/api/ai-assistant/conversations')->assertOk();
});

it('gives the queue job the process timeout of the configuration, and the stale limit the saved parameters', function () {
    config(['ai-assistant.queue.process_timeout_seconds' => 777]);
    Sanctum::actingAs(ais_super_admin());
    adv_put(['parameters' => ['agent.max_turn_seconds' => 300, 'timeout_seconds' => 60, 'connector.timeout_seconds' => 30]])->assertOk();

    expect((new RunAiTurn(1))->timeout)->toBe(777)
        ->and(RunAiTurn::timeoutSeconds())->toBe(390);
});

it('reads the operating limits of GET /config from the saved parameters', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('ai-assistant.use'));
    Sanctum::actingAs(ais_super_admin());
    adv_put(['parameters' => ['max_mentions' => 2, 'agent.poll_interval_ms' => 3000]])->assertOk();
    AiAssistantSetting::query()->update(['page_enabled' => true]);
    Sanctum::actingAs($user);

    $this->getJson('/api/ai-assistant/config')->assertOk()
        ->assertJsonPath('data.limits.max_mentions', 2)
        ->assertJsonPath('data.limits.poll_interval_ms', 3000);
});
