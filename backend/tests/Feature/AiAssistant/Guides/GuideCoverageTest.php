<?php

use App\Services\AiAssistant\Guides\GuideBundle;
use App\Services\AiAssistant\Guides\GuideBundleReader;
use App\Services\AiAssistant\Guides\GuideIndexEntry;
use App\Services\AiAssistant\Guides\GuideTool;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use App\Services\Workspaces\NavigationCatalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The `locale:key` pairs of the menu keys the bundle has no guide for.
 *
 * @param  list<string>  $menuKeys
 * @return list<string>
 */
function guides_missing(array $menuKeys, GuideBundle $bundle): array
{
    $missing = [];
    foreach ($menuKeys as $key) {
        foreach (['it', 'en'] as $locale) {
            if ($bundle->guide($key, $locale) === null) {
                $missing[] = "{$locale}:{$key}";
            }
        }
    }

    return $missing;
}

it('names a menu key that has no guide, and passes when every key has one', function () {
    $guide = ['key' => 'a', 'title' => 'A', 'summary' => 'S', 'sections' => []];
    $bundle = GuideBundle::fromArray(['version' => 1, 'locales' => [
        'it' => ['a' => $guide, 'b' => [...$guide, 'key' => 'b']],
        'en' => ['a' => $guide, 'b' => [...$guide, 'key' => 'b']],
    ]]);

    expect(guides_missing(['a'], $bundle))->toBe([])
        ->and(guides_missing(['a', 'b', 'c'], $bundle))->toBe(['it:c', 'en:c']);
});

it('has an Italian and an English guide for every page reachable from the menu', function () {
    $missing = guides_missing((new NavigationCatalogue)->keys(), app(GuideBundleReader::class)->bundle());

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
