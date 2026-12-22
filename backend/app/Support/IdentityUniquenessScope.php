<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ContactTypeEnum;
use App\Models\Contact;
use App\Models\PersonalData;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The entities whose personal-data cards share ONE identity namespace (user
 * directive 2026-08-06): a phone number already held by a USER, by an
 * ANAGRAFICA or by a REFERENTE blocks the creation of another anagrafica or
 * referente carrying it (`cards()`).
 *
 * The fiscal identifiers are unique PER MODULE instead (user directive
 * 2026-12-21, `moduleCards()`): one user, one anagrafica and one referente may
 * each carry the same codice fiscale or partita IVA, because a referente and
 * the anagrafica of their own company are often the same fiscal subject.
 *
 * `CompanySite` also owns cards through the `personable` morph and is
 * deliberately OUT: a site is a location of a company that its anagrafica
 * already represents, so its switchboard number is not a second person.
 *
 * The scope is a single source of truth for every surface that enforces the
 * constraint — `UniquePersonalDataIdentifier` (fiscal columns),
 * `ValidatesPhoneUniqueness` (contact rows), the contact endpoints and the
 * request-management client writer — and for the live duplicate panel
 * (`IdentityDuplicateFinder`), so none of them can drift apart.
 */
final class IdentityUniquenessScope
{
    /**
     * The fiscal identifier columns of a card. The column name is interpolated
     * into `whereRaw` (the value stays bound), so it may only ever come from
     * this allow-list, never from request input (backend.md §8).
     *
     * @var array<int, string>
     */
    public const array FISCAL_COLUMNS = ['tax_code', 'vat_number'];

    /** @var array<int, class-string<Model>> */
    private const array OWNERS = [User::class, Registry::class, Referent::class];

    /**
     * The cards inside the namespace, minus the one owned by the record under
     * edit — keeping its own values must stay a no-op, not a self-collision.
     *
     * The owner is excluded as a (type, id) PAIR, never by id alone: the three
     * morphs have independent primary keys, so referent #5 and registry #5 both
     * exist and dropping "personable_id = 5" would blind the check to the other.
     *
     * @param  class-string<Model>|null  $ignoreOwnerClass
     * @return Builder<PersonalData>
     */
    public static function cards(?string $ignoreOwnerClass = null, ?int $ignoreOwnerId = null): Builder
    {
        return PersonalData::query()
            ->whereIn('personable_type', self::morphClasses())
            ->when(
                $ignoreOwnerClass !== null && $ignoreOwnerId !== null,
                fn (Builder $query) => $query->whereNot(
                    fn (Builder $owned) => $owned
                        ->where('personable_type', self::morphClass($ignoreOwnerClass))
                        ->where('personable_id', $ignoreOwnerId),
                ),
            );
    }

    /**
     * The cards of ONE module, minus the one owned by the record under edit:
     * where a fiscal identifier has to be free (user directive 2026-12-21).
     *
     * @param  class-string<Model>  $ownerClass
     * @return Builder<PersonalData>
     */
    public static function moduleCards(string $ownerClass, ?int $ignoreOwnerId = null): Builder
    {
        return self::cards($ownerClass, $ignoreOwnerId)->where('personable_type', self::morphClass($ownerClass));
    }

    /**
     * The records whose cards may share a phone number with $owner's card
     * (user directive 2026-11-11): an anagrafica and the referenti linked to
     * it through `referent_registry`, in both directions. A small company's
     * switchboard is often its owner's mobile, so the company and its own
     * contact person holding the same number is not a duplicate identity.
     * How the owners are applied: phoneTakenOutside().
     *
     * @return array<class-string<Model>, array<int, int>>
     */
    public static function phoneSharingOwners(?Model $owner): array
    {
        return match (true) {
            $owner instanceof Registry => [Referent::class => self::ids($owner->referents()->pluck('referents.id')->all())],
            $owner instanceof Referent => [Registry::class => self::ids($owner->registries()->pluck('registries.id')->all())],
            default => [],
        };
    }

    /**
     * Whether a card of $cards, other than those of $sharingOwners, already
     * carries the phone number $normalized: THE phone gate of every write
     * surface (forms, contact endpoint, request work panel).
     *
     * A number one of the linked REFERENTI holds is free outright (support
     * request 2026-12-16): the owner's mobile is often the number of each of
     * their companies, so it may already sit on the cards of other companies
     * of theirs. Any other number held outside $sharingOwners stays taken.
     *
     * @param  Builder<PersonalData>  $cards  a `cards()` query
     * @param  array<class-string<Model>, array<int, int>>  $sharingOwners  see phoneSharingOwners()
     * @param  string  $normalized  already passed through ContactValueNormalizer::contact
     */
    public static function phoneTakenOutside(Builder $cards, array $sharingOwners, string $normalized): bool
    {
        $linkedReferentIds = $sharingOwners[Referent::class] ?? [];

        if ($linkedReferentIds !== [] && self::phoneTaken(self::ownedBy(Referent::class, $linkedReferentIds), $normalized)) {
            return false;
        }

        return self::phoneTaken(self::withoutOwners($cards, $sharingOwners), $normalized);
    }

    /**
     * Drops from $cards those owned by the given records, as (type, id) pairs
     * for the same reason `cards()` excludes its owner that way.
     *
     * @param  Builder<PersonalData>  $cards  a `cards()` query
     * @param  array<class-string<Model>, array<int, int>>  $owners  see phoneSharingOwners()
     * @return Builder<PersonalData>
     */
    private static function withoutOwners(Builder $cards, array $owners): Builder
    {
        foreach ($owners as $ownerClass => $ownerIds) {
            if ($ownerIds === []) {
                continue;
            }

            $cards->whereNot(
                fn (Builder $owned) => $owned
                    ->where('personable_type', self::morphClass($ownerClass))
                    ->whereIn('personable_id', $ownerIds),
            );
        }

        return $cards;
    }

    /**
     * The cards of the given records of one owner class.
     *
     * @param  class-string<Model>  $ownerClass
     * @param  array<int, int>  $ownerIds
     * @return Builder<PersonalData>
     */
    private static function ownedBy(string $ownerClass, array $ownerIds): Builder
    {
        return PersonalData::query()
            ->where('personable_type', self::morphClass($ownerClass))
            ->whereIn('personable_id', $ownerIds);
    }

    /**
     * Whether a card owned by $personableType (a morph alias) belongs to the
     * namespace at all — a company-site card does not, and is never checked.
     */
    public static function covers(?string $personableType): bool
    {
        return in_array($personableType, self::morphClasses(), true);
    }

    /**
     * Narrows $cards to those holding $normalized in ANY fiscal column (user
     * directive 2026-10-08): a company's codice fiscale is usually its partita
     * IVA, so the value one card stores as CF and another as P.IVA is the same
     * company. Matching column-to-column only would let that pair through.
     *
     * @param  Builder<PersonalData>  $cards  a `cards()` query
     * @param  string  $normalized  already passed through ContactValueNormalizer::taxCode
     * @return Builder<PersonalData>
     */
    public static function withFiscalIdentifier(Builder $cards, string $normalized): Builder
    {
        return $cards->where(function (Builder $query) use ($normalized): void {
            foreach (self::FISCAL_COLUMNS as $column) {
                $query->orWhereRaw("UPPER(TRIM({$column})) = ?", [$normalized]);
            }
        });
    }

    /**
     * Whether one of $cards already carries the phone number $normalized,
     * through the indexed `normalized_value` column (spec 0136 D-6) — an index
     * lookup, never a scan of every phone row in the namespace.
     *
     * @param  Builder<PersonalData>  $cards  a `cards()` query
     * @param  string  $normalized  already passed through ContactValueNormalizer::contact
     */
    private static function phoneTaken(Builder $cards, string $normalized): bool
    {
        return Contact::query()
            ->where('contactable_type', (new PersonalData)->getMorphClass())
            ->where('type', ContactTypeEnum::Phone->value)
            ->where('normalized_value', $normalized)
            ->whereIn('contactable_id', $cards->select('id'))
            ->exists();
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, int>
     */
    private static function ids(array $ids): array
    {
        return array_map(static fn (mixed $id): int => (int) $id, $ids);
    }

    /**
     * @return array<int, string>
     */
    private static function morphClasses(): array
    {
        return array_map(self::morphClass(...), self::OWNERS);
    }

    /**
     * @param  class-string<Model>  $ownerClass
     */
    private static function morphClass(string $ownerClass): string
    {
        /** @var Model $owner */
        $owner = new $ownerClass;

        return $owner->getMorphClass();
    }
}
