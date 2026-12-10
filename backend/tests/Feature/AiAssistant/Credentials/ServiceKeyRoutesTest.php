<?php

use App\Enums\AiService;
use App\Models\AiServiceCredential;
use App\Models\User;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

const ROUTE_FAKE_KEY = 'sk-ant-FAKE-SECRET-4242-wxyz';

beforeEach(function () {
    ais_fake_openrouter();
    Sanctum::actingAs(ais_super_admin());
});

it('PUT applies the key of each service at once, answering the status and never the key', function (string $service) {
    Log::spy();

    $response = $this->putJson("/api/ai-assistant/service-keys/{$service}", ['api_key' => ROUTE_FAKE_KEY])->assertOk()
        ->assertJsonPath("data.sections.service.credentials.{$service}.present", true)
        ->assertJsonPath("data.sections.service.credentials.{$service}.last_four", 'wxyz');

    expect(app(ApiKeySource::class)->keyFor(AiService::from($service)))->toBe(ROUTE_FAKE_KEY)
        ->and(DB::table('ai_service_credentials')->where('service', $service)->value('api_key'))->not->toContain('FAKE-SECRET')
        ->and(json_encode($response->json()))->not->toContain('FAKE-SECRET')
        ->and(json_encode($this->getJson('/api/ai-assistant/settings')->json()))->not->toContain('FAKE-SECRET')
        ->and(json_encode(Activity::query()->get()->toArray()))->not->toContain('FAKE-SECRET');
    Log::shouldNotHaveReceived('log');
})->with(['openrouter', 'anthropic', 'openai']);

it('PUT of one key leaves the other services and the active service untouched', function () {
    $this->putJson('/api/ai-assistant/service-keys/openai', ['api_key' => ROUTE_FAKE_KEY])->assertOk()
        ->assertJsonPath('data.sections.service.service', 'openrouter')
        ->assertJsonPath('data.sections.service.credentials.openrouter.last_four', '0000')
        ->assertJsonPath('data.sections.service.credentials.anthropic.present', false);
});

it('DELETE removes the key of each service at once, answering the status', function (string $service) {
    AiServiceCredential::query()->updateOrCreate(['service' => $service], ['api_key' => ROUTE_FAKE_KEY]);

    $response = $this->deleteJson("/api/ai-assistant/service-keys/{$service}")->assertOk()
        ->assertJsonPath("data.sections.service.credentials.{$service}.present", false);

    expect(AiServiceCredential::query()->where('service', $service)->exists())->toBeFalse()
        ->and(json_encode($response->json()))->not->toContain('FAKE-SECRET');
})->with(['openrouter', 'anthropic', 'openai']);

it('refuses an empty, blank, short, non-string or too long key and writes nothing, without echoing it', function (mixed $key) {
    $response = $this->putJson('/api/ai-assistant/service-keys/anthropic', ['api_key' => $key])->assertUnprocessable()
        ->assertJsonValidationErrors('api_key');

    expect(AiServiceCredential::query()->where('service', 'anthropic')->exists())->toBeFalse()
        ->and($response->getContent())->not->toContain(is_string($key) && strlen($key) > 8 ? substr($key, 0, 20) : 'NEVER-PRESENT');
})->with(['', '   ', 'short', 12345678, null, str_repeat('k', 513)]);

it('answers 404 to an unknown service on both routes', function () {
    $this->putJson('/api/ai-assistant/service-keys/gemini', ['api_key' => ROUTE_FAKE_KEY])->assertNotFound();
    $this->deleteJson('/api/ai-assistant/service-keys/gemini')->assertNotFound();
    $this->putJson('/api/ai-assistant/service-keys/gemini', ['api_key' => 'short'])->assertNotFound();
});

it('answers 403 to a user who is not super-admin, even with the assistant permission', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('ai-assistant.use', 'web'));
    Sanctum::actingAs($user);

    $this->putJson('/api/ai-assistant/service-keys/anthropic', ['api_key' => ROUTE_FAKE_KEY])->assertForbidden();
    $this->deleteJson('/api/ai-assistant/service-keys/openrouter')->assertForbidden();
    expect(AiServiceCredential::query()->where('service', 'anthropic')->exists())->toBeFalse()
        ->and(AiServiceCredential::query()->where('service', 'openrouter')->exists())->toBeTrue();
});

it('the settings save no longer accepts keys', function () {
    $this->putJson('/api/ai-assistant/settings/service', ['api_keys' => ['anthropic' => ROUTE_FAKE_KEY]])->assertOk();
    $this->putJson('/api/ai-assistant/settings/service', ['remove_api_keys' => ['openrouter']])->assertOk();

    expect(AiServiceCredential::query()->where('service', 'anthropic')->exists())->toBeFalse()
        ->and(AiServiceCredential::query()->where('service', 'openrouter')->exists())->toBeTrue();
});
