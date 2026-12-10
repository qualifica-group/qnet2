<?php

use App\Models\User;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use App\Services\AiAssistant\Settings\AiSurfaces;
use App\Services\AiAssistant\Settings\AiSurfacesService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('reads the surfaces from the configuration while nothing is saved', function () {
    config(['ai-assistant.floating_enabled' => true, 'ai-assistant.page_enabled' => false]);

    $surfaces = app(AiSurfacesService::class)->current();

    expect($surfaces->floatingEnabled)->toBeTrue()
        ->and($surfaces->pageEnabled)->toBeFalse();
});

it('saves the two switches and the settings snapshot reads them', function () {
    $actor = User::factory()->create();

    app(AiSurfacesService::class)->save(new AiSurfaces(floatingEnabled: false, pageEnabled: true), $actor);

    $surfaces = app(AiAssistantSettingsService::class)->effective()->surfaces;
    expect($surfaces->floatingEnabled)->toBeFalse()
        ->and($surfaces->pageEnabled)->toBeTrue()
        ->and(app(AiAssistantSettingsService::class)->current()->updated_by_id)->toBe($actor->id);
});

it('keeps a saved value over the configuration, also when the configuration changes later', function () {
    config(['ai-assistant.floating_enabled' => false]);
    app(AiSurfacesService::class)->save(new AiSurfaces(true, true), User::factory()->create());
    config(['ai-assistant.floating_enabled' => false]);

    expect(app(AiSurfacesService::class)->current()->floatingEnabled)->toBeTrue();
});
