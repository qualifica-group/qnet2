<?php

use App\Services\AiAssistant\Settings\AiSurfacesService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('reads the surfaces from the configuration while nothing is saved', function () {
    config(['ai-assistant.floating_enabled' => true, 'ai-assistant.page_enabled' => false]);

    $surfaces = app(AiSurfacesService::class)->current();

    expect($surfaces->floatingEnabled)->toBeTrue()
        ->and($surfaces->pageEnabled)->toBeFalse();
});
