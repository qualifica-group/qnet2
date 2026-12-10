<?php

use App\Models\AiAssistantSetting;
use App\Models\AiFallbackModel;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

// Seam: the rows of the settings and of the reserves across the update that turns the single provider into a list (spec 0458).

function providers_migration(): object
{
    return require database_path('migrations/2027_01_17_100000_replace_preferred_provider_with_preferred_providers.php');
}

it('turns the provider saved on the main model and on a reserve into the first of the list, and keeps the first going back', function () {
    app(AiAssistantSettingsService::class)->current();
    providers_migration()->down();
    DB::table('ai_assistant_settings')->update(['preferred_provider' => 'fast']);
    DB::table('ai_fallback_models')->insert([
        ['position' => 1, 'model_id' => 'acme/a', 'preferred_provider' => 'slow', 'created_at' => now(), 'updated_at' => now()],
        ['position' => 2, 'model_id' => 'acme/b', 'preferred_provider' => null, 'created_at' => now(), 'updated_at' => now()],
    ]);

    providers_migration()->up();

    expect(AiAssistantSetting::query()->first()->preferred_providers)->toBe(['fast'])
        ->and(AiFallbackModel::query()->orderBy('position')->get()->map->preferred_providers->all())->toBe([['slow'], null]);

    AiAssistantSetting::query()->first()->update(['preferred_providers' => ['fast', 'other']]);
    providers_migration()->down();

    expect(DB::table('ai_assistant_settings')->value('preferred_provider'))->toBe('fast')
        ->and(DB::table('ai_fallback_models')->orderBy('position')->pluck('preferred_provider')->all())->toBe(['slow', null]);
});
