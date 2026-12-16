<?php

declare(strict_types=1);

namespace App\Services\PublicDocs;

/**
 * Writes one in-app guide (`features/help/types.ts`) as Markdown for the public guides (spec 0461).
 * The guide text already uses Markdown bold (`**...**`), the only inline markup it allows.
 */
final class GuideMarkdownRenderer
{
    /** Callout blocks and their label in `lang/{locale}/public_docs.php`. */
    private const array CALLOUTS = ['tip', 'warning', 'note'];

    /**
     * @param  array<string, mixed>  $guide
     * @param  int  $level  heading level of the guide title; sections go one level below
     */
    public function render(array $guide, string $locale, int $level = 1): string
    {
        $parts = [str_repeat('#', $level).' '.$guide['title']];
        if (trim((string) ($guide['summary'] ?? '')) !== '') {
            $parts[] = $this->quote($guide['summary']);
        }
        foreach ($guide['sections'] as $section) {
            $parts[] = str_repeat('#', $level + 1).' '.$section['title'];
            foreach ($section['blocks'] as $block) {
                $parts[] = $this->block($block, $locale);
            }
        }

        return implode("\n\n", $parts)."\n";
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function block(array $block, string $locale): string
    {
        if (in_array($block['type'], self::CALLOUTS, true)) {
            $label = __("public_docs.callouts.{$block['type']}", [], $locale);

            return $this->quote("**{$label}:** {$block['text']}");
        }

        return match ($block['type']) {
            'steps' => implode("\n", array_map(static fn (int $i, string $item): string => ($i + 1).". {$item}", array_keys($block['items']), $block['items'])),
            'list' => implode("\n", array_map(static fn (string $item): string => "- {$item}", $block['items'])),
            'table' => $this->table($block['headers'], $block['rows']),
            default => $block['text'],
        };
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    private function table(array $headers, array $rows): string
    {
        $line = fn (array $cells): string => '| '.implode(' | ', array_map($this->cell(...), $cells)).' |';

        return implode("\n", [$line($headers), $line(array_fill(0, count($headers), '---')), ...array_map($line, $rows)]);
    }

    private function cell(string $text): string
    {
        return str_replace(['|', "\n"], ['\|', ' '], $text);
    }

    private function quote(string $text): string
    {
        return '> '.str_replace("\n", "\n> ", $text);
    }
}
