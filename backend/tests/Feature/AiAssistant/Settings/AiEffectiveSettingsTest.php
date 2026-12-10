<?php

use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('returns the initial values of the spec on first use', function () {
    $settings = app(AiAssistantSettingsService::class)->effective();

    expect($settings->enabled)->toBeTrue()
        ->and($settings->modelId)->toBe('deepseek/deepseek-v4-flash-0731')
        ->and($settings->routing)->toBe(['zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true])
        // REQUIREMENT CHANGED (security review): a new row carries the initial monthly caps of the configuration, not "no cap".
        ->and($settings->spendCapPersonUsd)->toBe('5.00')
        ->and($settings->spendCapTotalUsd)->toBe('20.00');
});

it('returns what the super-admin saved, and the switch off', function () {
    Http::fake();
    $service = app(AiAssistantSettingsService::class);

    // REQUIREMENT CHANGED (ticket 03; spec 0458, ticket 02: the company limit has its own route): the settings are saved one section at a time, through the sections API
    Sanctum::actingAs(ais_super_admin());
    $this->putJson('/api/ai-assistant/settings/general', ['enabled' => false])->assertOk();
    $this->putJson('/api/ai-assistant/spend-limits/company', ['period' => 'monthly', 'amount_usd' => '120'])->assertOk();
    // REQUIREMENT CHANGED (ticket 07): the sort is no longer a setting, a `sort` sent is ignored
    $this->putJson('/api/ai-assistant/settings/routing', ['sort' => 'price', 'zdr' => false])->assertOk();

    $settings = $service->effective();
    expect($settings->enabled)->toBeFalse()
        ->and($settings->routing)->toBe(['zdr' => false, 'data_collection' => 'deny', 'require_parameters' => true])
        ->and($settings->spendCapTotalUsd)->toBe('120.00');
});
