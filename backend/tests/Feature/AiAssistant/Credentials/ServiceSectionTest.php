<?php

use App\Enums\AiService;
use App\Models\AiAssistantSetting;
use App\Models\AiFallbackModel;
use App\Models\AiServiceCredential;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Credentials\AiServiceCredentialService;
use App\Services\AiAssistant\Credentials\DatabaseApiKeySource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function svc_section(): array
{
    return test()->getJson('/api/ai-assistant/settings')->assertOk()->json('data.sections.service');
}

beforeEach(function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());
});

it('binds the key source to the database', function () {
    expect(app(ApiKeySource::class))->toBeInstanceOf(DatabaseApiKeySource::class);
});

it('GET reports the active service, the status of each key and no error when the key is saved', function () {
    $section = svc_section();

    expect($section['service'])->toBe('openrouter')
        ->and(array_keys($section['credentials']))->toBe(['openrouter', 'anthropic', 'openai'])
        ->and($section['credentials']['openrouter'])->toMatchArray(['present' => true, 'last_four' => '0000'])
        ->and($section['credentials']['anthropic']['present'])->toBeFalse()
        ->and($section['key_error'])->toBeNull()
        ->and($section)->not->toHaveKey('direct_prices');
});

it('GET reports missing when the active service has no key, rejected when the service refused it', function () {
    AiServiceCredential::query()->delete();
    expect(svc_section()['key_error'])->toBe('missing');

    app(AiServiceCredentialService::class)->apply(['openrouter' => 'sk-or-other-1111'], [], null);
    app(AiServiceCredentialService::class)->markRejected(AiService::OpenRouter, app(AiServiceCredentialService::class)->fingerprint(AiService::OpenRouter));
    expect(svc_section()['key_error'])->toBe('rejected');

    $this->putJson('/api/ai-assistant/service-keys/openrouter', ['api_key' => 'sk-or-new-2222'])->assertOk()
        ->assertJsonPath('data.sections.service.key_error', null);
});

it('PUT refuses an unknown service', function () {
    $this->putJson('/api/ai-assistant/settings/service', ['service' => 'gemini'])->assertUnprocessable()->assertJsonValidationErrors('service');
    expect(AiServiceCredential::query()->count())->toBe(1);
});

it('changing the service clears model, reserves, level and provider; saving the same service clears nothing', function () {
    AiAssistantSetting::query()->update(['model_id' => 'acme/text-pro', 'reasoning_effort' => 'high', 'preferred_providers' => ['acme']]);
    AiFallbackModel::query()->create(['position' => 1, 'model_id' => 'acme/vision']);
    $this->getJson('/api/ai-assistant/settings')->assertOk();
    AiAssistantSetting::query()->update(['model_id' => 'acme/text-pro', 'reasoning_effort' => 'high', 'preferred_providers' => ['acme']]);

    $this->putJson('/api/ai-assistant/settings/service', ['service' => 'openrouter'])->assertOk();
    expect(AiAssistantSetting::query()->first()->only(['model_id', 'reasoning_effort']))->toBe(['model_id' => 'acme/text-pro', 'reasoning_effort' => 'high'])
        ->and(AiFallbackModel::query()->count())->toBe(1);

    $this->putJson('/api/ai-assistant/settings/service', ['service' => 'anthropic'])->assertOk()
        ->assertJsonPath('data.sections.service.service', 'anthropic')
        ->assertJsonPath('data.sections.service.key_error', 'missing');
    $row = AiAssistantSetting::query()->first();
    expect($row->service)->toBe('anthropic')
        ->and($row->model_id)->toBe('')
        ->and($row->reasoning_effort)->toBeNull()
        ->and($row->preferred_providers)->toBe([])
        ->and(AiFallbackModel::query()->count())->toBe(0);

    // Back to OpenRouter the model is empty too: nobody picked it from the catalog (ADR 0031 rule 7)
    $this->putJson('/api/ai-assistant/settings/service', ['service' => 'openrouter'])->assertOk();
    expect(AiAssistantSetting::query()->first()->model_id)->toBe('');
});

it('has no route to save or suggest prices: the prices of the direct services come from OpenRouter', function () {
    $this->putJson('/api/ai-assistant/settings/service', ['direct_prices' => []])->assertOk()
        ->assertJsonMissingPath('data.sections.service.direct_prices');
    $this->getJson('/api/ai-assistant/suggested-prices?service=anthropic&model_id=claude-sonnet-4-5')->assertNotFound();
});
