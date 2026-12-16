<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Models\Referent;
use Illuminate\Support\Str;

/**
 * Every referent id by normalised name, read once: case, accents, punctuation
 * and word order are ignored, so "CAF Laura Di Mattia" finds "Di Mattia Caf Laura".
 * A referent created after the read is added with remember().
 */
final class ReferentNameIndex
{
    /** @var array<string, list<int>>|null */
    private ?array $idsByKey = null;

    /**
     * @return list<int>
     */
    public function find(string $name): array
    {
        return $this->index()[self::key($name)] ?? [];
    }

    public function remember(string $name, int $referentId): void
    {
        $this->index();
        $this->idsByKey[self::key($name)][] = $referentId;
    }

    public static function key(string $name): string
    {
        $words = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($name)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        sort($words);

        return implode(' ', $words);
    }

    /**
     * @return array<string, list<int>>
     */
    private function index(): array
    {
        if ($this->idsByKey === null) {
            $this->idsByKey = [];

            foreach (Referent::query()->toBase()->get(['id', 'name']) as $row) {
                $this->idsByKey[self::key((string) $row->name)][] = (int) $row->id;
            }
        }

        return $this->idsByKey;
    }
}
