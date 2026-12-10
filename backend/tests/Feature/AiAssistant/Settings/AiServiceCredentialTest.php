<?php

use App\Enums\AiService;
use App\Models\AiServiceCredential;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

const FAKE_SERVICE_KEY = 'sk-test-FAKE-KEY-0000-wxyz';

it('stores the key encrypted and never serialises it or writes it to the activity log', function () {
    $credential = AiServiceCredential::query()->create(['service' => AiService::Anthropic, 'api_key' => FAKE_SERVICE_KEY]);

    $stored = DB::table('ai_service_credentials')->value('api_key');

    expect($stored)->not->toContain(FAKE_SERVICE_KEY)
        ->and($credential->fresh()->api_key)->toBe(FAKE_SERVICE_KEY)
        ->and($credential->fresh()->lastFour())->toBe('wxyz')
        ->and(json_encode($credential->fresh()->toArray()))->not->toContain(FAKE_SERVICE_KEY)
        ->and(json_encode(Activity::query()->get()->toArray()))->not->toContain(FAKE_SERVICE_KEY);
});

it('keeps one key per service', function () {
    AiServiceCredential::query()->create(['service' => AiService::OpenAi, 'api_key' => 'one']);
    AiServiceCredential::query()->create(['service' => AiService::OpenAi, 'api_key' => 'two']);
})->throws(QueryException::class);
