<?php

use App\Services\AiAssistant\Agent\AiTurnToolRunner;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    aiapi_configure(openLinks: false);
    Cache::flush();
});

it('offers the local guide tool alone when the connector is down and its tool list is not cached', function () {
    Http::fake(['connector.test/*' => Http::response('', 503)]);

    $tools = app(AiTurnToolRunner::class)->definitions('credential', app(AiAssistantSettingsService::class)->forTurn());

    expect(array_map(fn ($tool) => $tool->name, $tools))->toBe(['read_guide']);
});
