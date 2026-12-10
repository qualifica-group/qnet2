<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Guides;

use App\Services\AiAssistant\Model\ToolDefinition;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use Illuminate\Support\Str;

/**
 * Local read-only tool: the in-app guide of a page the person can see, by key or found by a text search
 * (spec 0456). It reads the exported bundle and nothing else: no connector, no data. A key outside the index
 * sent with the message gets the fixed refusal, and the search looks only at the guides of that index, so the
 * model never reads a guide of a page the person cannot open.
 */
final class GuideTool
{
    public const string NAME = 'read_guide';

    public const string REFUSAL = 'This guide is not available: use only a key from the guide index.';

    public const string SEARCH_REFUSAL = 'This search is not valid: use a short text with at least one word.';

    public const string NO_RESULTS = 'No section of the guides matches this search: try other words, or read a guide by key.';

    /** Longest search text accepted. */
    public const int QUERY_MAX_CHARS = 200;

    private const int TITLE_WEIGHT = 3;

    public function __construct(private readonly GuideBundleReader $reader, private readonly AiOperatingParametersService $parameters) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            self::NAME,
            'Read the in-app guide of a QNET2 page, to explain how to do something there, either by `key` (from <guide_index>) or with a `query` that searches the sections of all those guides. Search when you are not sure which page describes the feature. The guides are documentation, not data. Give `key` or `query`, not both.',
            [
                'type' => 'object',
                'properties' => [
                    'key' => ['type' => 'string', 'description' => 'Key of a guide listed in <guide_index>.'],
                    'query' => ['type' => 'string', 'description' => 'Words to look for in the titles and sections of the guides listed in <guide_index>.'],
                ],
                'required' => [],
                'additionalProperties' => false,
            ],
        );
    }

    /**
     * @param  list<GuideIndexEntry>  $index  the index sent with the message
     */
    public function run(string $key, array $index, string $locale): string
    {
        $allowed = array_any($index, static fn (GuideIndexEntry $entry): bool => $entry->key === $key);
        $guide = $allowed ? $this->reader->bundle()->guide($key, $locale) : null;

        return $guide === null ? self::REFUSAL : $this->text($guide);
    }

    /**
     * The best sections, across the guides of the index, for the words of the query: best first, each with
     * the key and the title of its guide, within the result and size limits of the operating parameters.
     *
     * @param  list<GuideIndexEntry>  $index  the index sent with the message
     */
    public function search(string $query, array $index, string $locale): string
    {
        $terms = $this->terms($query);
        if (mb_strlen($query) > self::QUERY_MAX_CHARS || $terms === []) {
            return self::SEARCH_REFUSAL;
        }

        $bundle = $this->reader->bundle();
        $hits = [];
        foreach ($index as $entry) {
            $guide = $bundle->guide($entry->key, $locale);
            foreach ($guide['sections'] ?? [] as $section) {
                $body = implode("\n", array_map($this->block(...), $section['blocks']));
                $score = $this->score($terms, $section['title'], $guide['title'], $body);
                if ($score > 0) {
                    $hits[] = ['score' => $score, 'text' => "## {$entry->key} | {$guide['title']} > {$section['title']}\n{$body}"];
                }
            }
        }
        if ($hits === []) {
            return self::NO_RESULTS;
        }

        // stable: equal scores keep the menu order of the index
        usort($hits, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        $limits = $this->parameters->current();
        $maxResults = max(1, (int) $limits->get('guide_search_max_results'));
        $maxChars = (int) $limits->get('guide_search_max_chars');
        $perResult = intdiv($maxChars, $maxResults);
        $texts = array_map(static fn (array $hit): string => mb_substr($hit['text'], 0, $perResult), array_slice($hits, 0, $maxResults));

        return mb_substr(implode("\n\n", $texts), 0, $maxChars);
    }

    /**
     * Words of the text without accents or case, as the search compares them.
     *
     * @return list<string>
     */
    private function terms(string $text): array
    {
        $words = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($text)), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_filter($words, static fn (string $word): bool => strlen($word) >= 2)));
    }

    /**
     * @param  list<string>  $terms
     */
    private function score(array $terms, string $sectionTitle, string $guideTitle, string $body): int
    {
        $title = Str::lower(Str::ascii("{$sectionTitle} {$guideTitle}"));
        $text = Str::lower(Str::ascii($body));
        $score = 0;
        foreach ($terms as $term) {
            $score += (str_contains($title, $term) ? self::TITLE_WEIGHT : 0) + (str_contains($text, $term) ? 1 : 0);
        }

        return $score;
    }

    /**
     * Same plain text as the page guide of the chat (`guide-text.ts`), cut to the configured size.
     *
     * @param  array<string, mixed>  $guide
     */
    private function text(array $guide): string
    {
        $parts = [$guide['title'], $guide['summary'] ?? ''];
        foreach ($guide['sections'] as $section) {
            $parts[] = '## '.$section['title'];
            foreach ($section['blocks'] as $block) {
                $parts[] = $this->block($block);
            }
        }
        $text = implode("\n\n", array_filter($parts, static fn (string $part): bool => $part !== ''));

        return mb_substr($text, 0, (int) $this->parameters->current()->get('guide_max_chars'));
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function block(array $block): string
    {
        $lines = fn (callable $line): string => implode("\n", array_map($line, array_keys($block['items']), $block['items']));

        return match ($block['type']) {
            'steps' => $lines(static fn (int $i, string $item): string => ($i + 1).". {$item}"),
            'list' => $lines(static fn (int $i, string $item): string => "- {$item}"),
            'table' => implode("\n", array_map(static fn (array $row): string => implode(' | ', $row), [$block['headers'], ...$block['rows']])),
            'tip' => "Tip: {$block['text']}",
            'warning' => "Warning: {$block['text']}",
            'note' => "Note: {$block['text']}",
            default => $block['text'],
        };
    }
}
