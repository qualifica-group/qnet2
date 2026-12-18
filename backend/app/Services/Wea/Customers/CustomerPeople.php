<?php

declare(strict_types=1);

namespace App\Services\Wea\Customers;

use App\Enums\ContactTypeEnum;
use App\Models\PersonalData;
use App\Models\Referent;
use App\Models\User;
use App\Services\Wea\Support\LegacyFormat;

/**
 * The `UserRefResource` and `ContactRefResource` objects of the legacy response.
 * Ids are the legacy numbers (`old_id`), null for a record born in qnet-2.
 */
final class CustomerPeople
{
    /**
     * @return array{id: ?int, name: ?string, last_name: ?string, full_name: string, email: ?string, avatar_url: ?string}|null
     */
    public static function user(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        [$name, $lastName] = self::names($user->personalData, (string) $user->name);

        return [
            'id' => $user->old_id,
            'name' => $name,
            'last_name' => $lastName,
            'full_name' => trim(($name ?? '').' '.($lastName ?? '')),
            'email' => $user->email,
            'avatar_url' => null,
        ];
    }

    /**
     * @return array{id: ?int, name: ?string, last_name: ?string, email: ?string, full_name: string}|null
     */
    public static function referent(?Referent $referent): ?array
    {
        if ($referent === null) {
            return null;
        }

        [$name, $lastName] = self::names($referent->personalData, (string) $referent->name);

        return [
            'id' => $referent->old_id,
            'name' => $name,
            'last_name' => $lastName,
            'email' => CustomerContacts::ofPerson($referent->personalData?->contacts ?? collect(), ContactTypeEnum::Email),
            'full_name' => self::referentFullName($name, $lastName),
        ];
    }

    /** Legacy `agent_full_name` / `signaler_full_name`: surname first. */
    public static function referentFullName(?string $name, ?string $lastName): string
    {
        return trim(($lastName ?? '').' '.($name ?? ''));
    }

    /**
     * @return array{0: ?string, 1: ?string} first and last name; a record without a card keeps its display name as first name
     */
    private static function names(?PersonalData $card, string $displayName): array
    {
        if ($card === null) {
            return [$displayName === '' ? null : LegacyFormat::name($displayName), null];
        }

        $first = LegacyFormat::name($card->first_name) ?: null;
        $last = LegacyFormat::name($card->last_name) ?: null;

        return $first === null && $last === null && $displayName !== '' ? [LegacyFormat::name($displayName), null] : [$first, $last];
    }
}
