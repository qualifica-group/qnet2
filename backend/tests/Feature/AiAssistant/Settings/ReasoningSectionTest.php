<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// Spec "Livello di ragionamento": the level is one of those the main model allows; the levels come from its descriptor.

function reasoning_models()
{
    $model = fn (string $id, ?array $reasoning) => array_filter([
        'id' => $id, 'name' => $id, 'context_length' => 100000,
        'architecture' => ['input_modalities' => ['text'], 'output_modalities' => ['text']],
        'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002'],
        'supported_parameters' => ['tools'],
        'reasoning' => $reasoning,
    ]);

    return Http::response(['data' => [
        $model('deepseek/deepseek-v4-flash-0731', ['supported_efforts' => ['low', 'medium', 'high', 'none'], 'default_effort' => 'medium', 'mandatory' => false]),
        $model('acme/no-none', ['supported_efforts' => ['low', 'high'], 'default_effort' => 'low', 'mandatory' => false]),
        $model('acme/plain', null),
    ]]);
}

beforeEach(function () {
    ais_fake_openrouter(reasoning_models());
    Sanctum::actingAs(ais_super_admin());
});

it('reads no level at first and saves one the main model allows', function () {
    $this->getJson('/api/ai-assistant/settings')->assertJsonPath('data.sections.reasoning.reasoning_effort', null);

    $this->putJson('/api/ai-assistant/settings/reasoning', ['reasoning_effort' => 'high'])->assertOk()
        ->assertJsonPath('data.sections.reasoning.reasoning_effort', 'high');
    $this->putJson('/api/ai-assistant/settings/reasoning', ['reasoning_effort' => 'none'])->assertOk()
        ->assertJsonPath('data.sections.reasoning.reasoning_effort', 'none');
    $this->putJson('/api/ai-assistant/settings/reasoning', ['reasoning_effort' => null])->assertOk()
        ->assertJsonPath('data.sections.reasoning.reasoning_effort', null);
});

it('refuses none for a model that does not declare it', function () {
    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'acme/no-none'])->assertOk();

    $this->putJson('/api/ai-assistant/settings/reasoning', ['reasoning_effort' => 'none'])->assertUnprocessable();
    $this->putJson('/api/ai-assistant/settings/reasoning', ['reasoning_effort' => 'low'])->assertOk();
});

it('refuses a level the main model does not allow', function () {
    $this->putJson('/api/ai-assistant/settings/reasoning', ['reasoning_effort' => 'xhigh'])
        ->assertUnprocessable()->assertJsonValidationErrors(['reasoning_effort']);
});

it('refuses any level for a main model that takes none', function () {
    $this->putJson('/api/ai-assistant/settings/model', ['model_id' => 'acme/plain'])->assertOk();

    $this->putJson('/api/ai-assistant/settings/reasoning', ['reasoning_effort' => 'low'])->assertUnprocessable();
    $this->putJson('/api/ai-assistant/settings/reasoning', ['reasoning_effort' => null])->assertOk();
});
