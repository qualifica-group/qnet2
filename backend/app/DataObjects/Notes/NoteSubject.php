<?php

declare(strict_types=1);

namespace App\DataObjects\Notes;

/**
 * The record card of GET /api/notes/subject (spec 0466): a title and a list of
 * fixed-key facts the client translates (D-3). Blank facts are dropped here,
 * so no host has to filter its own. A status fact may carry its stored color
 * token (D-8), the same one the grids paint it with.
 */
final readonly class NoteSubject
{
    /**
     * @param  array<string, string|null>  $fields  fact key => value, in display order
     * @param  array<string, string|null>  $colors  fact key => color token
     */
    public function __construct(
        public string $title,
        public array $fields = [],
        public array $colors = [],
    ) {}

    /**
     * @return array{title: string, fields: array<int, array{key: string, value: string, color?: string}>}
     */
    public function toArray(): array
    {
        $fields = [];

        foreach ($this->fields as $key => $value) {
            $value = trim((string) $value);

            if ($value === '') {
                continue;
            }

            $color = $this->colors[$key] ?? null;
            $fields[] = $color === null || $color === '' ? ['key' => $key, 'value' => $value] : ['key' => $key, 'value' => $value, 'color' => $color];
        }

        return ['title' => $this->title, 'fields' => $fields];
    }
}
