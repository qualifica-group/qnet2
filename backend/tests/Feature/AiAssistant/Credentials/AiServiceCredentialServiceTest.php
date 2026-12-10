<?php

use App\Enums\AiService;
use App\Models\AiServiceCredential;
use App\Models\User;
use App\Services\AiAssistant\Credentials\AiServiceCredentialService;
use App\Services\AiAssistant\Credentials\DatabaseApiKeySource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

const SERVICE_FAKE_KEY = 'sk-test-FAKE-SECRET-1234-abcd';

it('saves a key per service and reports only presence, last four, author and date', function () {
    $admin = User::factory()->create();

    app(AiServiceCredentialService::class)->apply([AiService::Anthropic->value => SERVICE_FAKE_KEY], [], $admin);

    $statuses = app(AiServiceCredentialService::class)->statuses();

    expect($statuses['anthropic'])->toMatchArray(['present' => true, 'last_four' => 'abcd'])
        ->and($statuses['anthropic']['updated_by'])->toBe(['id' => $admin->id, 'name' => $admin->name])
        ->and($statuses['anthropic']['updated_at'])->not->toBeNull()
        ->and($statuses['openai'])->toBe(['present' => false, 'last_four' => null, 'updated_at' => null, 'updated_by' => null])
        ->and(array_keys($statuses))->toBe(AiService::values());
});

it('never lets the key out through serialisation, the stored row, the activity log, the log or an error', function () {
    Log::spy();
    $service = app(AiServiceCredentialService::class);
    $service->apply([AiService::OpenAi->value => SERVICE_FAKE_KEY], [], User::factory()->create());
    $service->apply([AiService::OpenAi->value => SERVICE_FAKE_KEY.'-changed'], [], null);

    try {
        $service->apply(['unknown-service' => SERVICE_FAKE_KEY], [], null);
    } catch (InvalidArgumentException $e) {
        $message = $e->getMessage();
    }

    expect(json_encode($service->statuses()))->not->toContain('FAKE-SECRET')
        ->and(json_encode(AiServiceCredential::query()->get()->toArray()))->not->toContain('FAKE-SECRET')
        ->and(json_encode(Activity::query()->get()->toArray()))->not->toContain('FAKE-SECRET')
        ->and(DB::table('ai_service_credentials')->value('api_key'))->not->toContain('FAKE-SECRET')
        ->and($message ?? null)->not->toBeNull()->not->toContain('FAKE-SECRET');
    Log::shouldNotHaveReceived('log');
});

it('keeps the saved key when the field is empty', function () {
    $service = app(AiServiceCredentialService::class);
    $service->apply([AiService::Anthropic->value => SERVICE_FAKE_KEY], [], null);

    $service->apply([AiService::Anthropic->value => '', AiService::OpenAi->value => '   ', AiService::OpenRouter->value => null], [], null);

    expect((new DatabaseApiKeySource)->keyFor(AiService::Anthropic))->toBe(SERVICE_FAKE_KEY)
        ->and((new DatabaseApiKeySource)->keyFor(AiService::OpenAi))->toBeNull()
        ->and(AiServiceCredential::query()->count())->toBe(1);
});

it('removes a key only when asked explicitly', function () {
    $service = app(AiServiceCredentialService::class);
    $service->apply([AiService::Anthropic->value => SERVICE_FAKE_KEY, AiService::OpenAi->value => 'other-key-0000'], [], null);

    $service->apply([], [AiService::Anthropic->value], null);

    expect((new DatabaseApiKeySource)->keyFor(AiService::Anthropic))->toBeNull()
        ->and((new DatabaseApiKeySource)->keyFor(AiService::OpenAi))->toBe('other-key-0000')
        ->and($service->statuses()['anthropic']['present'])->toBeFalse();
});

it('reads the key of the service from the database source', function () {
    expect((new DatabaseApiKeySource)->keyFor(AiService::OpenRouter))->toBeNull();

    app(AiServiceCredentialService::class)->apply([AiService::OpenRouter->value => SERVICE_FAKE_KEY], [], null);

    expect((new DatabaseApiKeySource)->keyFor(AiService::OpenRouter))->toBe(SERVICE_FAKE_KEY);
});

it('keeps the saved key when the activity row of the change cannot be written', function () {
    $service = app(AiServiceCredentialService::class);
    $service->apply([AiService::OpenAi->value => SERVICE_FAKE_KEY], [], null);

    Activity::creating(fn () => throw new RuntimeException('log down'));
    try {
        expect(fn () => $service->apply([AiService::OpenAi->value => SERVICE_FAKE_KEY.'-new', AiService::Anthropic->value => SERVICE_FAKE_KEY], [], null))->toThrow(RuntimeException::class);
    } finally {
        Activity::flushEventListeners();
    }

    expect(AiServiceCredential::query()->count())->toBe(1)
        ->and(AiServiceCredential::query()->where('service', 'openai')->first()->api_key)->toBe(SERVICE_FAKE_KEY);
});
