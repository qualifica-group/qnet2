<?php

use App\Services\AiAssistant\Guides\GuideBundleReader;
use App\Services\PublicDocs\PublicGuideCatalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** @return array<string, mixed> */
function public_docs_guide(string $key, string $title, array $blocks = []): array
{
    return [
        'key' => $key,
        'title' => $title,
        'summary' => "Riassunto di {$title}.",
        'sections' => [['id' => 'overview', 'title' => 'A cosa serve', 'blocks' => $blocks ?: [['type' => 'paragraph', 'text' => "Testo di {$title}."]]]],
    ];
}

/** Serves these guides (Italian; English titles get an "EN " prefix) and this menu to the public docs. */
function public_docs_fixture(array $guides, array $menu): void
{
    $english = array_map(fn (array $guide) => [...$guide, 'title' => "EN {$guide['title']}"], $guides);
    $path = tempnam(sys_get_temp_dir(), 'guides');
    file_put_contents($path, json_encode(['version' => 1, 'locales' => ['it' => $guides, 'en' => $english]]));
    app()->instance(GuideBundleReader::class, new GuideBundleReader($path));
    config(['navigation.items' => $menu, 'public-docs-test.off' => false]);
}

beforeEach(function () {
    public_docs_fixture([
        'general' => public_docs_guide('general', 'Guida generale'),
        'invoices' => public_docs_guide('invoices', 'Fatture'),
        'dashboard' => public_docs_guide('dashboard', 'Dashboard'),
        'hidden' => public_docs_guide('hidden', 'Modulo spento'),
        'settings' => public_docs_guide('settings', 'Impostazioni'),
        'unlisted' => public_docs_guide('unlisted', 'Fuori menu'),
    ], [
        ['key' => 'dashboard', 'label' => 'navigation.dashboard', 'route' => '/dashboard'],
        ['key' => 'accounting', 'label' => 'navigation.accounting', 'route' => null, 'children' => [
            ['key' => 'invoices', 'label' => 'navigation.invoices', 'route' => '/invoices'],
        ]],
        ['key' => 'off-group', 'label' => 'navigation.off', 'route' => null, 'feature' => 'public-docs-test.off', 'children' => [
            ['key' => 'hidden', 'label' => 'navigation.hidden', 'route' => '/hidden'],
        ]],
    ]);
});

it('serves the llms.txt index without sign-in: general first, then menu order, then the footer pages', function () {
    $response = $this->get('/api/docs/llms.txt')->assertOk();

    expect($response->headers->get('Content-Type'))->toStartWith('text/plain')
        ->and($response->getContent())->toStartWith("# QNet\n\n> ")
        ->toContain('## Guide')
        ->toContain('- [Fatture]('.route('public-docs.show', ['key' => 'invoices', 'lang' => 'it']).'): Riassunto di Fatture.')
        ->toContain(route('public-docs.full', ['lang' => 'it']))
        ->toContain(route('public-docs.index', ['lang' => 'en']));

    $content = $response->getContent();
    $positions = array_map(fn (string $title) => strpos($content, "[{$title}]"), ['Guida generale', 'Dashboard', 'Fatture', 'Impostazioni']);
    expect($positions)->each->toBeInt()
        ->and($positions)->toBe(array_values(collect($positions)->sort()->all()));
});

it('leaves out the guides of a switched-off menu item and of pages outside the menu', function () {
    $index = $this->get('/api/docs/llms.txt')->assertOk()->getContent();
    $full = $this->get('/api/docs/llms-full.txt')->assertOk()->getContent();

    expect($index)->not->toContain('Modulo spento')->not->toContain('Fuori menu')
        ->and($full)->not->toContain('Modulo spento')->not->toContain('Fuori menu');
    $this->get('/api/docs/hidden.md')->assertNotFound();
    $this->get('/api/docs/unlisted.md')->assertNotFound();

    config(['public-docs-test.off' => true]);
    $this->get('/api/docs/hidden.md')->assertOk();
});

it('serves the English texts and links with lang=en', function () {
    $content = $this->get('/api/docs/llms.txt?lang=en')->assertOk()->getContent();

    expect($content)->toContain('## Guides')
        ->toContain('- [EN Fatture]('.route('public-docs.show', ['key' => 'invoices', 'lang' => 'en']).')')
        ->toContain(route('public-docs.index', ['lang' => 'it']));
});

it('writes one guide as Markdown with every kind of block', function () {
    public_docs_fixture(['invoices' => public_docs_guide('invoices', 'Fatture', [
        ['type' => 'paragraph', 'text' => 'Apri **Fatture**.'],
        ['type' => 'steps', 'items' => ['Premi Nuova.', 'Salva.']],
        ['type' => 'list', 'items' => ['Uno', 'Due']],
        ['type' => 'table', 'headers' => ['Campo', 'Uso'], 'rows' => [['Numero', 'A | B']]],
        ['type' => 'tip', 'text' => 'Usa i filtri.'],
        ['type' => 'warning', 'text' => 'Non si annulla.'],
        ['type' => 'note', 'text' => 'Serve il permesso.'],
    ])], [['key' => 'invoices', 'label' => 'navigation.invoices', 'route' => '/invoices']]);

    $response = $this->get('/api/docs/invoices.md')->assertOk();

    expect($response->headers->get('Content-Type'))->toStartWith('text/markdown')
        ->and($response->getContent())->toBe(implode("\n\n", [
            '# Fatture',
            '> Riassunto di Fatture.',
            '## A cosa serve',
            'Apri **Fatture**.',
            "1. Premi Nuova.\n2. Salva.",
            "- Uno\n- Due",
            "| Campo | Uso |\n| --- | --- |\n| Numero | A \\| B |",
            '> **Suggerimento:** Usa i filtri.',
            '> **Attenzione:** Non si annulla.',
            '> **Nota:** Serve il permesso.',
        ])."\n");

    expect($this->get('/api/docs/invoices.md?lang=en')->getContent())->toContain('> **Tip:** Usa i filtri.');
});

it('puts every published guide in llms-full.txt one heading level down', function () {
    $content = $this->get('/api/docs/llms-full.txt')->assertOk()->getContent();

    expect($content)->toStartWith("# QNet\n\n> ")
        ->toContain("---\n\n## Guida generale\n\n> Riassunto di Guida generale.\n\n### A cosa serve")
        ->toContain('## Dashboard')->toContain('## Fatture')->toContain('## Impostazioni');
});

it('answers 404 for an unknown guide and 422 for an unknown language', function () {
    $this->get('/api/docs/nope.md')->assertNotFound();
    $this->getJson('/api/docs/llms.txt?lang=fr')->assertUnprocessable();
});

it('answers 304 when the client already holds the same document', function () {
    $etag = $this->get('/api/docs/llms.txt')->assertOk()->headers->get('ETag');

    expect($etag)->not->toBeEmpty();
    $this->get('/api/docs/llms.txt', ['If-None-Match' => $etag])->assertStatus(304);
});

it('publishes every guide of the real bundle reachable from the menu, plus the general and footer guides', function () {
    app()->forgetInstance(GuideBundleReader::class);
    config(['navigation.items' => (require config_path('navigation.php'))['items']]);

    $published = array_keys(app(PublicGuideCatalogue::class)->guides('it'));

    expect($published[0])->toBe(PublicGuideCatalogue::GENERAL_KEY)
        ->and(array_slice($published, -2))->toBe(PublicGuideCatalogue::FOOTER_KEYS)
        ->and(count($published))->toBeGreaterThan(50);
});
