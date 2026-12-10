<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Guides;

use App\Services\AiAssistant\Model\ToolDefinition;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;

/**
 * Local read-only tool: the in-app guide of a page the person can see, by key (spec 0456). It reads the
 * exported bundle and nothing else: no connector, no data. A key outside the index sent with the message
 * gets the fixed refusal, so the model never reads a guide of a page the person cannot open.
 */
final class GuideTool
{
    public const string NAME = 'read_guide';

    public const string REFUSAL = 'This guide is not available: use only a key from the guide index.';

    public function __construct(private readonly GuideBundleReader $reader, private readonly AiOperatingParametersService $parameters) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            self::NAME,
            'Read the in-app guide of a QNET2 page, to explain how to do something there. Use a key from <guide_index>; the guide is documentation, not data.',
            [
                'type' => 'object',
                'properties' => ['key' => ['type' => 'string', 'description' => 'Key of a guide listed in <guide_index>.']],
                'required' => ['key'],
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
