<?php

use App\Services\AiAssistant\Guides\GuideBundleReader;
use App\Services\AiAssistant\Guides\GuideIndexEntry;
use App\Services\AiAssistant\Guides\GuideTool;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use App\Services\Workspaces\NavigationCatalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('has an Italian and an English guide for every page reachable from the menu', function () {
    $bundle = app(GuideBundleReader::class)->bundle();
    $missing = [];

    foreach ((new NavigationCatalogue)->keys() as $key) {
        foreach (['it', 'en'] as $locale) {
            if ($bundle->guide($key, $locale) === null) {
                $missing[] = "{$locale}:{$key}";
            }
        }
    }

    expect($missing)->toBe([], 'Menu pages without a guide: write content/{it,en}/<key>.ts and add the key to HELP_GUIDE_KEYS.');
});

it('has a non-empty title and summary for every guide in both languages', function () {
    $empty = [];

    foreach (['it', 'en'] as $locale) {
        $bundle = app(GuideBundleReader::class)->bundle();
        foreach ($bundle->keys($locale) as $key) {
            $guide = $bundle->guide($key, $locale);
            if (trim((string) ($guide['title'] ?? '')) === '' || trim((string) ($guide['summary'] ?? '')) === '') {
                $empty[] = "{$locale}:{$key}";
            }
        }
    }

    expect($empty)->toBe([]);
});

it('finds a guide added to the bundle file like the others, with no restart and no cache to clear', function () {
    $path = tempnam(sys_get_temp_dir(), 'guides');
    $guide = fn (string $title) => ['key' => 'brand-new', 'title' => $title, 'summary' => 'Summary', 'sections' => []];
    $write = fn (array $locales) => file_put_contents($path, json_encode(['version' => 1, 'locales' => $locales]));
    $index = [new GuideIndexEntry('brand-new', 'Brand new', 'Group', 'Group > Brand new')];

    $write(['it' => [], 'en' => []]);
    $tool = fn () => (new GuideTool(new GuideBundleReader($path), app(AiOperatingParametersService::class)))->run('brand-new', $index, 'it');
    expect($tool())->toBe(GuideTool::REFUSAL);

    $write(['it' => ['brand-new' => $guide('Nuova pagina')], 'en' => ['brand-new' => $guide('New page')]]);
    expect($tool())->toContain('Nuova pagina');

    unlink($path);
});
