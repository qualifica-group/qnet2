<?php

use App\Models\AiEmptyScreenSetting;
use App\Services\AiAssistant\Settings\AiEmptyScreen;
use App\Services\AiAssistant\Settings\AiEmptyScreenService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Ticket 10: text and three suggestions of the empty chat screen, one set per language.
it('gives the new defaults for each language when nothing is saved', function () {
    $service = app(AiEmptyScreenService::class);

    $it = $service->get('it');
    $en = $service->get('en');

    expect($it->text)->toBe('Chiedimi di leggere o cambiare i tuoi dati, oppure come si fa qualcosa in QNET2')
        ->and($it->suggestions)->toHaveCount(3)
        ->and($en->text)->not->toBe($it->text)
        ->and($en->suggestions)->toHaveCount(3)
        ->and($service->all())->toHaveKeys(['it', 'en'])
        ->and(AiEmptyScreenSetting::query()->count())->toBe(0);
});

it('saves a language without touching the other one', function () {
    $service = app(AiEmptyScreenService::class);

    $saved = $service->save('it', 'Testo nuovo', ['Uno', 'Due', 'Tre']);
    $service->save('it', 'Testo ancora piu nuovo', ['A', 'B', 'C']);

    expect($saved)->toEqual(new AiEmptyScreen('Testo nuovo', ['Uno', 'Due', 'Tre']))
        ->and($service->get('it')->text)->toBe('Testo ancora piu nuovo')
        ->and($service->get('it')->suggestions)->toBe(['A', 'B', 'C'])
        ->and($service->get('en'))->toEqual($service->all()['en'])
        ->and($service->get('en')->text)->not->toBe('Testo ancora piu nuovo')
        ->and(AiEmptyScreenSetting::query()->count())->toBe(1);
});

it('refuses an unknown language and invalid content without saving', function (string $locale, string $text, array $suggestions) {
    expect(fn () => app(AiEmptyScreenService::class)->save($locale, $text, $suggestions))
        ->toThrow(InvalidArgumentException::class)
        ->and(AiEmptyScreenSetting::query()->count())->toBe(0);
})->with([
    'unknown language' => ['fr', 'Testo', ['a', 'b', 'c']],
    'empty text' => ['it', '  ', ['a', 'b', 'c']],
    'two suggestions' => ['it', 'Testo', ['a', 'b']],
    'empty suggestion' => ['it', 'Testo', ['a', '', 'c']],
]);

it('falls back to the default of an unknown language through the default language', function () {
    expect(app(AiEmptyScreenService::class)->get('de'))->toEqual(app(AiEmptyScreenService::class)->get('it'));
});
