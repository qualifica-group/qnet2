<?php

declare(strict_types=1);

namespace App\Services\Wea\Customers;

/**
 * Sort keys of the legacy `/customers` list (CompanySortDTO): the keys of its
 * `companies` table columns plus its aliases. Whatever qnet-2 can order by is in
 * CustomerQuery; the other keys are accepted and fall back to the default.
 */
final class CustomerSort
{
    public const string DEFAULT_KEY = 'updated_at';

    public const string DEFAULT_DIRECTION = 'desc';

    public const array DIRECTIONS = ['asc', 'desc'];

    private const array KEYS = [
        'id', 'name', 'email', 'pec', 'phone', 'fax', 'fiscalcode', 'piva', 'sdi', 'address', 'address2', 'city', 'zip',
        'province_name', 'nation_description', 'website', 'employees', 'responsible', 'responsible_phone', 'assigned_id',
        'assigned2_id', 'commercial_supervisor_id', 'assigned_by', 'agent_full_name', 'signaler_full_name', 'service_id',
        'is_supplier', 'note', 'sector_ea', 'agreement_status', 'note_convenzione', 'size_class', 'comunicazione_email',
        'created_at', 'updated_at',
    ];

    private const array ALIASES = [
        'company_name' => 'name',
        'ragione_sociale' => 'name',
        'province_id' => 'province_name',
        'nation' => 'nation_description',
        'agent_id' => 'agent_full_name',
        'signaler_id' => 'signaler_full_name',
    ];

    /**
     * @return list<string>
     */
    public static function allowed(): array
    {
        return [...self::KEYS, ...array_keys(self::ALIASES)];
    }

    public static function resolve(?string $sortBy): string
    {
        $key = strtolower(trim((string) $sortBy));
        $key = self::ALIASES[$key] ?? $key;

        return in_array($key, self::KEYS, true) ? $key : self::DEFAULT_KEY;
    }

    public static function direction(?string $direction): string
    {
        $direction = strtolower(trim((string) $direction));

        return in_array($direction, self::DIRECTIONS, true) ? $direction : self::DEFAULT_DIRECTION;
    }
}
