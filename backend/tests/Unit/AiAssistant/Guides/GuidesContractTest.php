<?php

use App\Services\AiAssistant\Guides\GuideBundle;
use App\Services\AiAssistant\Guides\GuideIndexEntry;

it('accepts an index entry with the four fields and gives them back', function () {
    $data = ['key' => 'work-orders', 'title' => 'Commesse', 'group' => 'Produzione', 'path' => 'Produzione > Commesse'];

    expect(GuideIndexEntry::fromArray($data)->toArray())->toBe($data);
});

it('rejects an index entry that is incomplete, has extras, or is malformed', function (array $data) {
    GuideIndexEntry::fromArray($data);
})->with([
    'missing field' => [['key' => 'a', 'title' => 'T', 'group' => 'G']],
    'extra field' => [['key' => 'a', 'title' => 'T', 'group' => 'G', 'path' => 'P', 'x' => 'y']],
    'not text' => [['key' => 'a', 'title' => 1, 'group' => 'G', 'path' => 'P']],
    'key with a path separator' => [['key' => '../secret', 'title' => 'T', 'group' => 'G', 'path' => 'P']],
    'key in capitals' => [['key' => 'Work', 'title' => 'T', 'group' => 'G', 'path' => 'P']],
    'blank title' => [['key' => 'a', 'title' => ' ', 'group' => 'G', 'path' => 'P']],
    'very long path' => [['key' => 'a', 'title' => 'T', 'group' => 'G', 'path' => str_repeat('x', 161)]],
])->throws(InvalidArgumentException::class);

function guideFixture(string $key, string $title): array
{
    return ['key' => $key, 'title' => $title, 'summary' => '', 'sections' => []];
}

it('looks a guide up by key and locale', function () {
    $bundle = GuideBundle::fromArray(['version' => 1, 'locales' => [
        'it' => ['general' => guideFixture('general', 'Generale')],
        'en' => ['general' => guideFixture('general', 'General')],
    ]]);

    expect($bundle->guide('general', 'en')['title'])->toBe('General')
        ->and($bundle->guide('nope', 'it'))->toBeNull()
        ->and($bundle->keys('it'))->toBe(['general']);
});

it('rejects a bundle with another version, locales with different keys, or a guide with the wrong key', function (array $data) {
    GuideBundle::fromArray($data);
})->with([
    'other version' => [['version' => 2, 'locales' => ['it' => ['a' => guideFixture('a', 'A')]]]],
    'different keys' => [['version' => 1, 'locales' => ['it' => ['a' => guideFixture('a', 'A')], 'en' => ['b' => guideFixture('b', 'B')]]]],
    'key mismatch' => [['version' => 1, 'locales' => ['it' => ['a' => guideFixture('b', 'A')]]]],
    'no locales' => [['version' => 1, 'locales' => []]],
])->throws(InvalidArgumentException::class);
