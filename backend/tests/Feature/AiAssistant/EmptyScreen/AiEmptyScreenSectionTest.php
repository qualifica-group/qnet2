<?php

use App\Models\AiEmptyScreenSetting;
use App\Models\User;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// Ticket 10: the empty screen is a section of the settings page, saved with PUT /api/ai-assistant/settings/empty_screen.

function es_payload(array $override = []): array
{
    return array_replace_recursive([
        'it' => ['text' => 'Chiedimi i dati', 'suggestions' => ['Leggi A', 'Scrivi B', 'Guida C']],
        'en' => ['text' => 'Ask me for data', 'suggestions' => ['Read A', 'Write B', 'Guide C']],
    ], $override);
}

it('reads the default text and suggestions of both languages when nothing is saved', function () {
    Sanctum::actingAs(ais_super_admin());

    $section = $this->getJson('/api/ai-assistant/settings')->assertOk()->json('data.sections.empty_screen');

    expect(array_keys($section))->toBe(['it', 'en'])
        ->and($section['it']['text'])->toBe('Chiedimi di leggere o cambiare i tuoi dati, oppure come si fa qualcosa in QNET2')
        ->and($section['it']['suggestions'])->toHaveCount(3)
        ->and($section['en']['suggestions'])->toHaveCount(3)
        ->and(AiEmptyScreenSetting::query()->count())->toBe(0);
});

it('saves both languages and answers them back', function () {
    Sanctum::actingAs(ais_super_admin());

    $this->putJson('/api/ai-assistant/settings/empty_screen', es_payload())
        ->assertOk()
        ->assertJsonPath('data.sections.empty_screen.it.text', 'Chiedimi i dati')
        ->assertJsonPath('data.sections.empty_screen.en.suggestions.2', 'Guide C');

    expect(AiEmptyScreenSetting::query()->count())->toBe(2)
        ->and(AiEmptyScreenSetting::query()->where('locale', 'en')->value('text'))->toBe('Ask me for data');
});

it('refuses a missing language, an empty text, a wrong count and an over-long value, saving nothing', function (array $payload, string $field) {
    Sanctum::actingAs(ais_super_admin());

    $this->putJson('/api/ai-assistant/settings/empty_screen', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(AiEmptyScreenSetting::query()->count())->toBe(0);
})->with([
    'missing english' => [['it' => es_payload()['it']], 'en'],
    'empty text' => [es_payload(['it' => ['text' => '  ']]), 'it.text'],
    'long text' => [es_payload(['en' => ['text' => str_repeat('x', 601)]]), 'en.text'],
    'two suggestions' => [['it' => ['text' => 'T', 'suggestions' => ['a', 'b']]] + es_payload(), 'it.suggestions'],
    'empty suggestion' => [es_payload(['it' => ['suggestions' => ['a', '', 'c']]]), 'it.suggestions.1'],
    'long suggestion' => [es_payload(['en' => ['suggestions' => ['a', 'b', str_repeat('x', 161)]]]), 'en.suggestions.2'],
]);

it('forbids every user who is not a super-admin', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->putJson('/api/ai-assistant/settings/empty_screen', es_payload())->assertForbidden();

    expect(AiEmptyScreenSetting::query()->count())->toBe(0);
});

it('gives the turn snapshot the screen of the current language, the default when none is saved', function () {
    $service = app(AiAssistantSettingsService::class);

    app()->setLocale('en');
    expect($service->forTurn()->emptyScreen->text)->toBe('Ask me to read or change your data, or how to do something in QNET2');

    Sanctum::actingAs(ais_super_admin());
    $this->putJson('/api/ai-assistant/settings/empty_screen', es_payload())->assertOk();

    app()->setLocale('it');
    expect($service->forTurn()->emptyScreen->text)->toBe('Chiedimi i dati');
    app()->setLocale('en');
    expect($service->forTurn()->emptyScreen->text)->toBe('Ask me for data');
});

it('exposes on GET /config the text and suggestions in the language of the user', function () {
    config()->set('ai-assistant.page_enabled', true);
    $user = aiapi_user();
    $admin = ais_super_admin();
    Sanctum::actingAs($admin);
    $this->putJson('/api/ai-assistant/settings/empty_screen', es_payload())->assertOk();

    Sanctum::actingAs($user);

    $this->withHeaders(['Accept-Language' => 'it'])->getJson('/api/ai-assistant/config')
        ->assertOk()
        ->assertJsonPath('data.empty_screen.text', 'Chiedimi i dati')
        ->assertJsonPath('data.empty_screen.suggestions', ['Leggi A', 'Scrivi B', 'Guida C']);
    $this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/ai-assistant/config')
        ->assertOk()
        ->assertJsonPath('data.empty_screen.text', 'Ask me for data');
});

it('exposes the default screen on GET /config when the administrator saved nothing', function () {
    config()->set('ai-assistant.page_enabled', true);
    Sanctum::actingAs(aiapi_user());

    $this->withHeaders(['Accept-Language' => 'it'])->getJson('/api/ai-assistant/config')
        ->assertOk()
        ->assertJsonPath('data.empty_screen.text', 'Chiedimi di leggere o cambiare i tuoi dati, oppure come si fa qualcosa in QNET2')
        ->assertJsonCount(3, 'data.empty_screen.suggestions');
});
