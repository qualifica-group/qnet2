<?php

declare(strict_types=1);

namespace App\Support\Notes;

use App\Enums\ContactTypeEnum;
use App\Models\Contact;
use App\Models\Referent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Facts shared by the hosts' note subject cards (spec 0466): the referent with
 * its contacts, a record's own contacts and the "code — title" label. Contacts
 * are personal data, so they only reach a viewer who may open the card they
 * belong to (D-4).
 */
final class NoteSubjectFields
{
    public const string REFERENT_CONTACTS_PERMISSION = 'referents.view';

    public const string REGISTRY_CONTACTS_PERMISSION = 'registries.view';

    /**
     * @return array<string, string|null>
     */
    public static function referent(?Referent $referent, User $viewer): array
    {
        if ($referent === null) {
            return [];
        }

        $contacts = self::contacts($referent, $viewer, self::REFERENT_CONTACTS_PERMISSION);

        return [
            'referent' => $referent->name,
            'referent_phone' => $contacts['phone'],
            'referent_email' => $contacts['email'],
        ];
    }

    /**
     * The primary phone and email of $owner's personal-data card (D-5), or
     * nulls when $viewer lacks $permission.
     *
     * @return array{phone: string|null, email: string|null}
     */
    public static function contacts(Model $owner, User $viewer, string $permission): array
    {
        if (! $viewer->can($permission)) {
            return ['phone' => null, 'email' => null];
        }

        $owner->loadMissing('personalData.contacts');

        /** @var Collection<int, Contact> $contacts */
        $contacts = $owner->getRelation('personalData')?->contacts ?? collect();

        return [
            'phone' => self::pick($contacts, ContactTypeEnum::Phone),
            'email' => self::pick($contacts, ContactTypeEnum::Email),
        ];
    }

    public static function codeAndTitle(?string $code, ?string $title): ?string
    {
        $parts = array_filter([trim((string) $code), trim((string) $title)], fn (string $part): bool => $part !== '');

        return $parts === [] ? null : implode(' — ', $parts);
    }

    /**
     * @param  Collection<int, Contact>  $contacts
     */
    private static function pick(Collection $contacts, ContactTypeEnum $type): ?string
    {
        $ofType = $contacts->filter(fn (Contact $contact): bool => $contact->type === $type);

        return ($ofType->first(fn (Contact $contact): bool => $contact->is_primary) ?? $ofType->first())?->value;
    }
}
