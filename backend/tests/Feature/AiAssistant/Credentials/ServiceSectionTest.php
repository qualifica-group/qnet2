<?php

use App\Enums\AiService;
use App\Models\AiAssistantSetting;
use App\Models\AiFallbackModel;
use App\Models\AiServiceCredential;
use App\Models\User;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Credentials\AiServiceCredentialService;
use App\Services\AiAssistant\Credentials\DatabaseApiKeySource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

const SVC_FAKE_KEY = 'sk-ant-FAKE-SECRET-9999-wxyz';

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
        ->and($section['direct_prices'])->toBe([]);
});

it('GET reports missing when the active service has no key, rejected when the service refused it', function () {
    AiServiceCredential::query()->delete();
    expect(svc_section()['key_error'])->toBe('missing');

    app(AiServiceCredentialService::class)->apply(['openrouter' => 'sk-or-other-1111'], [], null);
    app(AiServiceCredentialService::class)->markRejected(AiService::OpenRouter, app(AiServiceCredentialService::class)->fingerprint(AiService::OpenRouter));
    expect(svc_section()['key_error'])->toBe('rejected');

    $this->putJson('/api/ai-assistant/settings/service', ['api_keys' => ['openrouter' => 'sk-or-new-2222']])->assertOk()
        ->assertJsonPath('data.sections.service.key_error', null);
});

it('PUT saves the key encrypted, keeps it on an empty field and removes it only when asked, never letting it out', function () {
    Log::spy();
    $this->putJson('/api/ai-assistant/settings/service', ['api_keys' => ['anthropic' => SVC_FAKE_KEY]])->assertOk()
        ->assertJsonPath('data.sections.service.credentials.anthropic.present', true)
        ->assertJsonPath('data.sections.service.credentials.anthropic.last_four', 'wxyz');

    $response = $this->putJson('/api/ai-assistant/settings/service', ['api_keys' => ['anthropic' => '']])->assertOk();
    expect(app(ApiKeySource::class)->keyFor(AiService::Anthropic))->toBe(SVC_FAKE_KEY)
        ->and(DB::table('ai_service_credentials')->where('service', 'anthropic')->value('api_key'))->not->toContain('FAKE-SECRET')
        ->and(json_encode($response->json()))->not->toContain('FAKE-SECRET')
        ->and(json_encode(Activity::query()->get()->toArray()))->not->toContain('FAKE-SECRET')
        ->and(json_encode($this->getJson('/api/ai-assistant/settings')->json()))->not->toContain('FAKE-SECRET');

    $this->putJson('/api/ai-assistant/settings/service', ['remove_api_keys' => ['anthropic']])->assertOk()
        ->assertJsonPath('data.sections.service.credentials.anthropic.present', false);
    Log::shouldNotHaveReceived('log');
});

it('PUT refuses an unknown service, a service for a key and a non-string key without echoing the key', function () {
    $this->putJson('/api/ai-assistant/settings/service', ['service' => 'gemini'])->assertUnprocessable()->assertJsonValidationErrors('service');
    $response = $this->putJson('/api/ai-assistant/settings/service', ['api_keys' => ['gemini' => SVC_FAKE_KEY]])->assertUnprocessable();
    expect(json_encode($response->json()))->not->toContain('FAKE-SECRET');
    $this->putJson('/api/ai-assistant/settings/service', ['remove_api_keys' => ['gemini']])->assertUnprocessable();
    expect(AiServiceCredential::query()->count())->toBe(1);
});

it('changing the service clears model, reserves, level and provider; saving the same service clears nothing', function () {
    AiAssistantSetting::query()->update(['model_id' => 'acme/text-pro', 'reasoning_effort' => 'high', 'preferred_provider' => 'acme']);
    AiFallbackModel::query()->create(['position' => 1, 'model_id' => 'acme/vision']);
    $this->getJson('/api/ai-assistant/settings')->assertOk();
    AiAssistantSetting::query()->update(['model_id' => 'acme/text-pro', 'reasoning_effort' => 'high', 'preferred_provider' => 'acme']);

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
        ->and($row->preferred_provider)->toBeNull()
        ->and(AiFallbackModel::query()->count())->toBe(0);

    // Back to OpenRouter the model is empty too: nobody picked it from the catalog (ADR 0031 rule 7)
    $this->putJson('/api/ai-assistant/settings/service', ['service' => 'openrouter'])->assertOk();
    expect(AiAssistantSetting::query()->first()->model_id)->toBe('');
});

it('PUT saves the prices of the direct services as the whole list and requires input and output', function () {
    $body = ['direct_prices' => [
        ['service' => 'anthropic', 'model_id' => 'claude-sonnet-4-5', 'prices' => ['input' => '3', 'output' => '15', 'cache_read' => '0.3', 'cache_write' => null, 'reasoning' => null]],
        ['service' => 'openai', 'model_id' => 'gpt-5', 'prices' => ['input' => '1.25', 'output' => '10']],
    ]];

    $this->putJson('/api/ai-assistant/settings/service', $body)->assertOk()
        ->assertJsonPath('data.sections.service.direct_prices.0.model_id', 'claude-sonnet-4-5')
        ->assertJsonPath('data.sections.service.direct_prices.0.prices.cache_read', '0.3')
        ->assertJsonPath('data.sections.service.direct_prices.1.service', 'openai');

    $body['direct_prices'][1]['prices']['output'] = null;
    $this->putJson('/api/ai-assistant/settings/service', $body)->assertUnprocessable();

    $this->putJson('/api/ai-assistant/settings/service', ['direct_prices' => []])->assertOk()
        ->assertJsonPath('data.sections.service.direct_prices', []);
});

it('GET suggested-prices proposes the OpenRouter public prices for a model, null when unlisted, and is super-admin only', function () {
    Http::swap(new Factory);
    ais_fake_openrouter(Http::response(['data' => [
        ['id' => 'anthropic/claude-sonnet-4.5', 'pricing' => ['prompt' => '0.000003', 'completion' => '0.000015', 'input_cache_read' => '0.0000003']],
    ]]));

    $this->getJson('/api/ai-assistant/suggested-prices?service=anthropic&model_id=claude-sonnet-4-5')->assertOk()
        ->assertJsonPath('data.prices.input', '3')->assertJsonPath('data.prices.output', '15')->assertJsonPath('data.prices.cache_read', '0.3');
    $this->getJson('/api/ai-assistant/suggested-prices?service=anthropic&model_id=claude-unknown')->assertOk()->assertJsonPath('data.prices', null);
    $this->getJson('/api/ai-assistant/suggested-prices?service=openrouter&model_id=x')->assertUnprocessable();
    $this->getJson('/api/ai-assistant/suggested-prices?service=openai')->assertUnprocessable();

    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/ai-assistant/suggested-prices?service=openai&model_id=gpt-5')->assertForbidden();
});
