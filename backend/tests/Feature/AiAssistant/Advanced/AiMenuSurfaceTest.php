<?php

use App\Models\AiAssistantSetting;
use App\Models\User;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use App\Services\NavigationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

// Ticket 08: the menu item of the assistant page follows the switch saved on the settings page.

function aimenu_has_item(User $user): bool
{
    return collect(app(NavigationService::class)->for($user))->contains('key', 'ai-assistant');
}

it('shows the item while the saved page switch is on and hides it when it is off, whatever the configuration says', function (bool $config) {
    config(['ai-assistant.page_enabled' => $config]);
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('ai-assistant.use'));
    app(AiAssistantSettingsService::class)->current();

    AiAssistantSetting::query()->update(['page_enabled' => true]);
    expect(aimenu_has_item($user))->toBeTrue();

    AiAssistantSetting::query()->update(['page_enabled' => false]);
    expect(aimenu_has_item($user))->toBeFalse();
})->with([true, false]);
