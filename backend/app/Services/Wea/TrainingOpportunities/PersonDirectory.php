<?php

declare(strict_types=1);

namespace App\Services\Wea\TrainingOpportunities;

use Illuminate\Support\Facades\DB;

/**
 * The people of one page (users or referents) the way the legacy serializes them: legacy id
 * (`old_id`, null for a record born in qnet-2), first name and last name from the personal-data
 * card (the record's own `name` when it has none).
 */
final class PersonDirectory
{
    /**
     * @param  array<int, array{id: ?int, name: ?string, last_name: ?string}>  $people  by qnet-2 id
     */
    private function __construct(private readonly array $people) {}

    /**
     * @param  string  $table  `users` or `referents`
     * @param  string  $personableType  the personal-data morph alias (`user`, `referent`)
     * @param  list<int>  $ids
     */
    public static function load(string $table, string $personableType, array $ids): self
    {
        $ids = array_values(array_unique(array_filter($ids)));

        if ($ids === []) {
            return new self([]);
        }

        $cards = DB::table('personal_data')
            ->where('personable_type', $personableType)
            ->whereIn('personable_id', $ids)
            ->get(['personable_id', 'first_name', 'last_name'])
            ->keyBy('personable_id');

        $people = [];

        foreach (DB::table($table)->whereIn('id', $ids)->get(['id', 'old_id', 'name']) as $row) {
            $card = $cards->get($row->id);

            $people[(int) $row->id] = [
                'id' => $row->old_id === null ? null : (int) $row->old_id,
                'name' => $card?->first_name ?? $row->name,
                'last_name' => $card?->last_name,
            ];
        }

        return new self($people);
    }

    /** `{id, name, last_name}` of the legacy contact/user relations; null when there is no one. */
    public function relation(?int $id): ?array
    {
        return $id === null ? null : ($this->people[$id] ?? null);
    }

    public function legacyId(?int $id): ?int
    {
        return $this->relation($id)['id'] ?? null;
    }

    /** "name last_name", as the legacy builds the operator label. */
    public function fullName(?int $id): ?string
    {
        $person = $this->relation($id);

        return $person === null ? null : trim($person['name'].' '.$person['last_name']);
    }
}
