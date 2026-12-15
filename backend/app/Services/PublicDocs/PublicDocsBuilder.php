<?php

declare(strict_types=1);

namespace App\Services\PublicDocs;

/**
 * The three public documents of the in-app guides (spec 0461): the llms.txt index, the whole text
 * (llms-full.txt) and one guide. All of them come from PublicGuideCatalogue, so they never drift
 * from the "?" panel.
 */
final class PublicDocsBuilder
{
    public const array LOCALES = ['it', 'en'];

    public const string DEFAULT_LOCALE = 'it';

    public function __construct(
        private readonly PublicGuideCatalogue $catalogue,
        private readonly GuideMarkdownRenderer $renderer,
    ) {}

    public function index(string $locale): string
    {
        // Step 1: header with what QNet is and where the other documents are
        $other = $locale === 'it' ? 'en' : 'it';
        $parts = [
            $this->header($locale),
            __('public_docs.usage', [], $locale),
            implode("\n", [
                '- '.__('public_docs.full_link', ['url' => route('public-docs.full', ['lang' => $locale])], $locale),
                '- '.__('public_docs.other_language_link', ['url' => route('public-docs.index', ['lang' => $other])], $locale),
            ]),
        ];

        // Step 2: one link per published guide, in menu order
        $links = [];
        foreach ($this->catalogue->guides($locale) as $key => $guide) {
            $url = route('public-docs.show', ['key' => $key, 'lang' => $locale]);
            $links[] = "- [{$guide['title']}]({$url}): ".$this->oneLine((string) ($guide['summary'] ?? ''));
        }
        $parts[] = '## '.__('public_docs.guides_heading', [], $locale)."\n\n".implode("\n", $links);

        return implode("\n\n", $parts)."\n";
    }

    public function full(string $locale): string
    {
        $guides = array_map(fn (array $guide): string => rtrim($this->renderer->render($guide, $locale, 2)), $this->catalogue->guides($locale));

        return implode("\n\n---\n\n", [$this->header($locale), ...array_values($guides)])."\n";
    }

    public function guide(string $key, string $locale): ?string
    {
        $guide = $this->catalogue->guide($key, $locale);

        return $guide === null ? null : $this->renderer->render($guide, $locale);
    }

    private function header(string $locale): string
    {
        return '# '.__('public_docs.title', [], $locale)."\n\n> ".__('public_docs.description', [], $locale);
    }

    private function oneLine(string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    }
}
