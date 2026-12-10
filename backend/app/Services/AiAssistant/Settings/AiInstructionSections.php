<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use InvalidArgumentException;

/**
 * The instructions of the assistant as seven named sections (spec 0456, ADR 0029). The prompt still
 * receives one text: `compose()` joins the sections in the fixed order, each under its `## ` heading,
 * the same format `AiDefaultInstructions::TEXT` has today.
 */
final readonly class AiInstructionSections
{
    /** Section key => heading, in the order they are composed. */
    public const array HEADINGS = [
        'role' => 'Ruolo',
        'constraints' => 'Vincoli',
        'context' => 'Contesto',
        'format' => 'Formato',
        'examples' => 'Esempi',
        'avoid' => 'Risultati da evitare',
        'success_criteria' => 'Criteri di riuscita',
    ];

    public const array KEYS = ['role', 'constraints', 'context', 'format', 'examples', 'avoid', 'success_criteria'];

    /** @var array<string, string> */
    private array $sections;

    /**
     * @param  array<string, string>  $sections  key => text; blank texts are dropped
     */
    public function __construct(array $sections = [])
    {
        $unknown = array_diff(array_keys($sections), self::KEYS);
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown instruction section.');
        }

        $ordered = [];
        foreach (self::KEYS as $key) {
            if (isset($sections[$key]) && trim($sections[$key]) !== '') {
                $ordered[$key] = trim($sections[$key]);
            }
        }
        $this->sections = $ordered;
    }

    /**
     * Splits a text written with `## <heading>` lines. Text before the first known heading, and under a
     * heading that is not one of the seven, stays with the section before it.
     */
    public static function fromText(string $text): self
    {
        $headings = array_flip(self::HEADINGS);
        $sections = [];
        $current = null;

        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            if (str_starts_with($line, '## ') && isset($headings[substr($line, 3)]) && ! isset($sections[$headings[substr($line, 3)]])) {
                $current = $headings[substr($line, 3)];
                $sections[$current] = '';

                continue;
            }
            $key = $current ?? '';
            $sections[$key] = ($sections[$key] ?? '').$line."\n";
        }

        return new self(self::foldLeading($sections));
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        return $this->sections;
    }

    public function get(string $key): ?string
    {
        return $this->sections[$key] ?? null;
    }

    public function compose(): string
    {
        $parts = [];
        foreach ($this->sections as $key => $text) {
            $parts[] = '## '.self::HEADINGS[$key]."\n".$text;
        }

        return implode("\n\n", $parts);
    }

    /**
     * The text before the first known heading goes in front of the first section (the role when there is none).
     *
     * @param  array<string, string>  $sections
     * @return array<string, string>
     */
    private static function foldLeading(array $sections): array
    {
        $leading = trim($sections[''] ?? '');
        unset($sections['']);
        if ($leading !== '') {
            $first = array_key_first($sections) ?? 'role';
            $sections[$first] = $leading."\n\n".ltrim($sections[$first] ?? '');
        }

        return $sections;
    }
}
