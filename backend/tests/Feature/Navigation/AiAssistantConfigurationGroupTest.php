<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('groups the AI assistant settings pages under Configurazione for a super-admin', function () {
    Role::query()->firstOrCreate(['name' => 'super-admin']);
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    Sanctum::actingAs($user);

    $configuration = collect($this->getJson('/api/navigation')->json('data'))->firstWhere('key', 'configuration');
    $group = collect($configuration['children'])->firstWhere('key', 'config-ai-assistant');

    expect($group['label'])->toBe('navigation.aiSettings')
        ->and($group['route'])->toBeNull()
        // A list, not a map by key: a repeated page would hide in the map
        ->and(array_column($group['children'], 'key'))->toBe(['ai-assistant-settings', 'ai-assistant-costs', 'ai-assistant-restrictions', 'ai-assistant-spend-limits'])
        ->and(collect($group['children'])->pluck('route', 'key')->all())->toBe([
            'ai-assistant-settings' => '/dev/ai-assistant-settings',
            'ai-assistant-costs' => '/dev/ai-assistant-costs',
            'ai-assistant-restrictions' => '/dev/ai-assistant-restrictions',
            'ai-assistant-spend-limits' => '/dev/ai-assistant-spend-limits',
        ]);
});

it('hides the AI settings group from anyone who is not a super-admin', function () {
    Sanctum::actingAs(User::factory()->create());

    expect(navigationNodeKeys($this->getJson('/api/navigation')->json('data'))->all())
        ->not->toContain('config-ai-assistant', 'ai-assistant-settings', 'ai-assistant-costs', 'ai-assistant-restrictions', 'ai-assistant-spend-limits');
});
