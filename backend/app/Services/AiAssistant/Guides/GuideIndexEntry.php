<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Guides;

use InvalidArgumentException;

/**
 * One entry of the guide index the frontend sends with every message (spec 0456): the guides the person
 * can see, from the menu already filtered by permissions. The model reads the index and asks for one
 * guide by `key`; it never gets a guide that is not in the index.
 */
final readonly class GuideIndexEntry
{
    public const int KEY_MAX = 80;

    public const int TEXT_MAX = 160;

    public function __construct(
        public string $key,
        public string $title,
        public string $group,
        public string $path,
    ) {
        if (preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $key) !== 1 || strlen($key) > self::KEY_MAX) {
            throw new InvalidArgumentException('A guide key is not a kebab-case key.');
        }
        foreach ([$title, $group, $path] as $text) {
            if (trim($text) === '' || mb_strlen($text) > self::TEXT_MAX) {
                throw new InvalidArgumentException('A guide index text is empty or too long.');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data  exactly `key`, `title`, `group`, `path`, all strings
     *
     * @throws InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        $fields = ['key', 'title', 'group', 'path'];
        if (count($data) !== count($fields) || array_diff($fields, array_keys($data)) !== []) {
            throw new InvalidArgumentException('A guide index entry has missing or unknown fields.');
        }
        foreach ($fields as $field) {
            if (! is_string($data[$field])) {
                throw new InvalidArgumentException('A guide index field is not text.');
            }
        }

        return new self($data['key'], $data['title'], $data['group'], $data['path']);
    }

    /**
     * @return array{key: string, title: string, group: string, path: string}
     */
    public function toArray(): array
    {
        return ['key' => $this->key, 'title' => $this->title, 'group' => $this->group, 'path' => $this->path];
    }
}
