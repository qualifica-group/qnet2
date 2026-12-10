<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Guides;

use InvalidArgumentException;

/**
 * The in-app guides exported from the frontend content for the backend (spec 0456): one file,
 * `{ "version": 1, "locales": { "it": { "<key>": HelpGuide }, "en": { ... } } }`, where HelpGuide is
 * `{ key, title, summary, sections: [{ id, title, blocks }] }` as in `features/help/types.ts`.
 * Both locales hold the same keys.
 */
final readonly class GuideBundle
{
    public const int VERSION = 1;

    /**
     * @param  array<string, array<string, array<string, mixed>>>  $locales  locale => key => guide
     */
    public function __construct(public array $locales)
    {
        if ($locales === [] || count(array_unique(array_map(fn (array $guides): string => implode(',', array_keys($guides)), $locales))) !== 1) {
            throw new InvalidArgumentException('The guide bundle needs the same keys in every locale.');
        }
        foreach ($locales as $guides) {
            foreach ($guides as $key => $guide) {
                if (($guide['key'] ?? null) !== $key || ! is_string($guide['title'] ?? null) || ! is_array($guide['sections'] ?? null)) {
                    throw new InvalidArgumentException('A guide in the bundle has the wrong shape.');
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data  the decoded file
     *
     * @throws InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        if (($data['version'] ?? null) !== self::VERSION || ! is_array($data['locales'] ?? null)) {
            throw new InvalidArgumentException('The guide bundle has an unknown version or no locales.');
        }

        return new self($data['locales']);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function guide(string $key, string $locale): ?array
    {
        return $this->locales[$locale][$key] ?? null;
    }

    /**
     * @return list<string>
     */
    public function keys(string $locale): array
    {
        return array_keys($this->locales[$locale] ?? []);
    }
}
