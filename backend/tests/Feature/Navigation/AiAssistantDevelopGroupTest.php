<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// REQUIREMENT CHANGED (2026-12-11): the AI settings group moves from Configurazione to Develop, for developers only.
it('groups the AI assistant settings pages under Develop for a super-admin', function () {
    Role::query()->firstOrCreate(['name' => 'super-admin']);
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    Sanctum::actingAs($user);

    $navigation = collect($this->getJson('/api/navigation')->json('data'));
    $develop = $navigation->firstWhere('key', 'develop');
    $group = collect($develop['children'])->firstWhere('key', 'develop-ai-assistant');

    expect($group['label'])->toBe('navigation.aiSettings')
        ->and($group['route'])->toBeNull()
        // A list, not a map by key: a repeated page would hide in the map
        ->and(array_column($group['children'], 'key'))->toBe(['ai-assistant-settings', 'ai-assistant-costs', 'ai-assistant-restrictions', 'ai-assistant-spend-limits'])
        ->and(collect($group['children'])->pluck('route', 'key')->all())->toBe([
            'ai-assistant-settings' => '/dev/ai-assistant-settings',
            'ai-assistant-costs' => '/dev/ai-assistant-costs',
            'ai-assistant-restrictions' => '/dev/ai-assistant-restrictions',
            'ai-assistant-spend-limits' => '/dev/ai-assistant-spend-limits',
        ])
        ->and(navigationNodeKeys([$navigation->firstWhere('key', 'configuration')])->all())
        ->not->toContain('develop-ai-assistant', 'ai-assistant-settings', 'ai-assistant-costs', 'ai-assistant-restrictions', 'ai-assistant-spend-limits');
});

it('hides the AI settings group from anyone who is not a super-admin', function () {
    Sanctum::actingAs(User::factory()->create());

    expect(navigationNodeKeys($this->getJson('/api/navigation')->json('data'))->all())
        ->not->toContain('develop-ai-assistant', 'ai-assistant-settings', 'ai-assistant-costs', 'ai-assistant-restrictions', 'ai-assistant-spend-limits');
});
