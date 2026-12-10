<?php

use App\Models\AiAssistantSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// Seam: the `provider` section of `/api/ai-assistant/settings` (spec 0456, "Fornitori del modello").

beforeEach(function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());
});

it('reads the preference, the saved model and the data collection criteria the list is filtered by', function () {
    $this->getJson('/api/ai-assistant/settings')->assertOk()
        ->assertJsonPath('data.sections.provider', [
            'preferred_provider' => null,
            'service' => 'openrouter',
            'model_id' => 'deepseek/deepseek-v4-flash-0731',
            'zdr' => true,
            'data_collection' => 'deny',
        ]);
});

it('saves a preferred provider and clears it with null, touching nothing else', function () {
    $before = $this->getJson('/api/ai-assistant/settings')->json('data.sections.routing');

    $this->putJson('/api/ai-assistant/settings/provider', ['preferred_provider' => 'deepinfra/fp8'])
        ->assertOk()->assertJsonPath('data.sections.provider.preferred_provider', 'deepinfra/fp8');
    expect(AiAssistantSetting::query()->first()->preferred_provider)->toBe('deepinfra/fp8')
        ->and($this->getJson('/api/ai-assistant/settings')->json('data.sections.routing'))->toBe($before);

    $this->putJson('/api/ai-assistant/settings/provider', ['preferred_provider' => null])
        ->assertOk()->assertJsonPath('data.sections.provider.preferred_provider', null);
});

it('rejects a provider tag with spaces or markup and writes nothing', function (mixed $bad) {
    $this->putJson('/api/ai-assistant/settings/provider', ['preferred_provider' => $bad])
        ->assertUnprocessable()->assertJsonValidationErrors('preferred_provider');

    expect(AiAssistantSetting::query()->first()?->preferred_provider)->toBeNull();
})->with(['a b', '<script>', str_repeat('a', 121), [['x']]]);

it('goes back to the fastest provider when the main model changes, and keeps the preference otherwise', function () {
    $this->putJson('/api/ai-assistant/settings/provider', ['preferred_provider' => 'deepinfra/fp8'])->assertOk();

    $this->putJson('/api/ai-assistant/settings/general', ['enabled' => false])->assertOk();
    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'deepseek/deepseek-v4-flash-0731'])->assertOk();
    expect(AiAssistantSetting::query()->first()->preferred_provider)->toBe('deepinfra/fp8');

    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'acme/text-pro'])
        ->assertOk()->assertJsonPath('data.sections.provider.preferred_provider', null)
        ->assertJsonPath('data.sections.provider.model_id', 'acme/text-pro');
});
