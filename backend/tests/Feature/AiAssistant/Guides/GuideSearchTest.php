<?php

use App\Services\AiAssistant\Guides\GuideBundleReader;
use App\Services\AiAssistant\Guides\GuideIndexEntry;
use App\Services\AiAssistant\Guides\GuideTool;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** @return array<string, mixed> */
function search_guide(string $key, string $title, string $sectionTitle, string $text): array
{
    return [
        'key' => $key,
        'title' => $title,
        'summary' => 'Riassunto',
        'sections' => [['id' => 'one', 'title' => $sectionTitle, 'blocks' => [['type' => 'paragraph', 'text' => $text]]]],
    ];
}

/** Writes a bundle file holding these guides in both locales and returns its path. */
function search_bundle(array $guides): string
{
    $path = tempnam(sys_get_temp_dir(), 'guides');
    file_put_contents($path, json_encode(['version' => 1, 'locales' => ['it' => $guides, 'en' => $guides]]));

    return $path;
}

function search_run(string $path, string $query, string ...$indexKeys): string
{
    $index = array_map(fn (string $key) => new GuideIndexEntry($key, $key, 'Gruppo', "Gruppo > {$key}"), $indexKeys);

    return (new GuideTool(new GuideBundleReader($path), app(AiOperatingParametersService::class)))->search($query, $index, 'it');
}

it('finds a section of a visible guide, with the key and the title of its guide', function () {
    $path = search_bundle(['fatture' => search_guide('fatture', 'Fatture', 'Esportare i dati', 'Premi Esporta per scaricare il file.')]);

    $result = search_run($path, 'come esportare?', 'fatture');

    expect($result)->toContain('fatture')->toContain('Fatture')->toContain('Esportare i dati')->toContain('Premi Esporta');
    unlink($path);
});

it('matches without caring for accents or case', function () {
    $path = search_bundle(['a' => search_guide('a', 'Anagrafiche', 'Perché non salva', 'Controlla il codice fiscale.')]);

    expect(search_run($path, 'PERCHE', 'a'))->toContain('Perché non salva');
    unlink($path);
});

it('never returns a guide that is not in the index of the message', function () {
    $path = search_bundle([
        'visible' => search_guide('visible', 'Visibile', 'Fatture', 'Le fatture si esportano qui.'),
        'hidden' => search_guide('hidden', 'Nascosta', 'Fatture', 'Le fatture si esportano anche qui.'),
    ]);

    $result = search_run($path, 'fatture', 'visible');

    expect($result)->toContain('Visibile')->not->toContain('Nascosta')->not->toContain('hidden')
        ->and(search_run($path, 'fatture'))->toBe(GuideTool::NO_RESULTS);
    unlink($path);
});

it('refuses with a fixed text an empty, blank, symbol-only or too long query', function (string $query) {
    $path = search_bundle(['a' => search_guide('a', 'A', 'Sezione', 'Testo')]);

    expect(search_run($path, $query, 'a'))->toBe(GuideTool::SEARCH_REFUSAL);
    unlink($path);
})->with(['empty' => '', 'spaces' => '   ', 'symbols' => '?! -', 'too long' => str_repeat('fatture ', 40)]);

it('says so with a fixed text when nothing matches', function () {
    $path = search_bundle(['a' => search_guide('a', 'A', 'Sezione', 'Testo')]);

    expect(search_run($path, 'inesistente', 'a'))->toBe(GuideTool::NO_RESULTS);
    unlink($path);
});

it('keeps the results within the number and the size saved in the advanced settings', function () {
    $guides = [];
    foreach (['a', 'b', 'c', 'd', 'e'] as $key) {
        $guides[$key] = search_guide($key, "Guida {$key}", 'Fatture', str_repeat('fatture ', 300));
    }
    $path = search_bundle($guides);
    app(AiOperatingParametersService::class)->save(['guide_search_max_results' => 2, 'guide_search_max_chars' => 600]);

    $result = search_run($path, 'fatture', ...array_keys($guides));

    expect(substr_count($result, '## '))->toBe(2)->and(mb_strlen($result))->toBeLessThanOrEqual(600);
    unlink($path);
});

it('finds a guide added to the bundle file like the others, with no restart and no cache to clear', function () {
    $path = search_bundle([]);
    expect(search_run($path, 'novità', 'brand-new'))->toBe(GuideTool::NO_RESULTS);

    file_put_contents($path, json_encode(['version' => 1, 'locales' => [
        'it' => ['brand-new' => search_guide('brand-new', 'Pagina nuova', 'Una novità', 'Descrive la novità.')],
        'en' => ['brand-new' => search_guide('brand-new', 'New page', 'News', 'Describes the news.')],
    ]]));

    expect(search_run($path, 'novità', 'brand-new'))->toContain('Pagina nuova');
    unlink($path);
});
