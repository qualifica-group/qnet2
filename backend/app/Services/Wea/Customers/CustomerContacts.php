<?php

declare(strict_types=1);

namespace App\Services\Wea\Customers;

use App\Enums\ContactTypeEnum;
use App\Models\Contact;
use Illuminate\Support\Collection;

/**
 * Picks the legacy single-value contact columns (email, pec, phone, phone2, fax,
 * website, Referente 1/2 channels) out of a card's contact rows.
 */
final class CustomerContacts
{
    /**
     * The primary contact of the kind, as the migration wrote the legacy column.
     *
     * @param  Collection<int, Contact>  $contacts
     */
    public static function primary(Collection $contacts, ContactTypeEnum $type): ?string
    {
        return self::value($contacts->first(
            static fn (Contact $contact): bool => $contact->type === $type && $contact->is_primary && ! self::isResponsibleChannel($contact),
        ));
    }

    /**
     * The legacy `phone2`: the first phone that is not the primary one.
     *
     * @param  Collection<int, Contact>  $contacts
     */
    public static function secondaryPhone(Collection $contacts): ?string
    {
        return self::value($contacts->first(
            static fn (Contact $contact): bool => $contact->type === ContactTypeEnum::Phone && ! $contact->is_primary && ! self::isResponsibleChannel($contact),
        ));
    }

    /**
     * A channel the legacy "Referente N" columns left on the registry itself.
     *
     * @param  Collection<int, Contact>  $contacts
     */
    public static function responsibleChannel(Collection $contacts, int $slot, ContactTypeEnum $type): ?string
    {
        return self::value($contacts->first(
            static fn (Contact $contact): bool => $contact->type === $type && $contact->label === CustomerLegacyMaps::RESPONSIBLE_LABEL.$slot,
        ));
    }

    /**
     * A referent's own channel: its primary one, else the first of the kind.
     *
     * @param  Collection<int, Contact>  $contacts
     */
    public static function ofPerson(Collection $contacts, ContactTypeEnum $type): ?string
    {
        $ofType = $contacts->filter(static fn (Contact $contact): bool => $contact->type === $type);

        return self::value($ofType->firstWhere('is_primary', true) ?? $ofType->first());
    }

    private static function isResponsibleChannel(Contact $contact): bool
    {
        return str_starts_with((string) $contact->label, CustomerLegacyMaps::RESPONSIBLE_LABEL);
    }

    private static function value(?Contact $contact): ?string
    {
        $value = $contact?->value;

        return $value === null || $value === '' ? null : $value;
    }
}
