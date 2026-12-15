<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\DataObjects\PersonalData\CreatePersonalData;
use App\DataObjects\Referents\CreateReferentData;
use App\DataObjects\Users\ProfileData;
use App\Enums\PersonalDataTypeEnum;
use App\Enums\ReferentContactScopeEnum;
use App\Models\Referent;
use App\Models\ReferentType;
use App\Models\User;
use App\Services\ReferentService;
use Closure;
use Database\Seeders\QualificaCatalog\LegacyCommercialPartnerCatalogue as Catalogue;

/**
 * The referent standing for a legacy commercial partner, by the name in the
 * collaborators' file or by the qnet-2 user the legacy names (the G.A.3). A user
 * without a referent of its own gets an internal referent linked to the account,
 * once; a catalogue name nobody has yet gets its internal referent, once. Answers
 * are cached: each name or user is resolved a single time.
 */
final class LegacyPartnerReferents
{
    /** @var array<string, int|null> */
    private array $resolved = [];

    private int $created = 0;

    public function __construct(private readonly ReferentService $referents) {}

    /**
     * @param  Closure(string): void  $warn
     */
    public function forName(string $name, User $actor, Closure $warn): ?int
    {
        if (isset(Catalogue::REFERENTS[$name])) {
            return $this->existing(Catalogue::REFERENTS[$name], sprintf('"%s"', $name), $warn);
        }

        if (isset(Catalogue::USERS[$name])) {
            return $this->forUser(Catalogue::USERS[$name], $actor, $warn);
        }

        if (isset(Catalogue::NEW_REFERENTS[$name])) {
            return $this->named(Catalogue::NEW_REFERENTS[$name], $actor);
        }

        $warn(sprintf('"%s": nessun referente indicato, offerte lasciate senza partner.', $name));

        return null;
    }

    /**
     * @param  Closure(string): void  $warn
     */
    public function forUser(int $userId, User $actor, Closure $warn): ?int
    {
        $userId = Catalogue::USER_ALIASES[$userId] ?? $userId;
        $key = 'user:'.$userId;

        if (array_key_exists($key, $this->resolved)) {
            return $this->resolved[$key];
        }

        $linked = Referent::query()->where('user_id', $userId)->value('id');

        return $this->resolved[$key] = match (true) {
            $linked !== null => (int) $linked,
            isset(Catalogue::USER_REFERENTS[$userId]) => $this->existing(Catalogue::USER_REFERENTS[$userId], sprintf('Utente #%d', $userId), $warn),
            default => $this->create($userId, $actor, $warn),
        };
    }

    public function createdCount(): int
    {
        return $this->created;
    }

    /**
     * @param  Closure(string): void  $warn
     */
    private function existing(int $referentId, string $label, Closure $warn): ?int
    {
        $key = 'referent:'.$referentId;

        if (! array_key_exists($key, $this->resolved)) {
            $this->resolved[$key] = Referent::query()->whereKey($referentId)->exists() ? $referentId : null;
        }

        if ($this->resolved[$key] === null) {
            $warn(sprintf('%s: il referente #%d non esiste.', $label, $referentId));
        }

        return $this->resolved[$key];
    }

    /**
     * The internal referent linked to the user, from the user's personal-data card.
     *
     * @param  Closure(string): void  $warn
     */
    private function create(int $userId, User $actor, Closure $warn): ?int
    {
        $user = User::query()->with('personalData')->find($userId);

        if ($user?->personalData === null) {
            $warn(sprintf('Utente #%d inesistente o senza scheda anagrafica: nessun referente.', $userId));

            return null;
        }

        return $this->createInternal($actor, $user->personalData->first_name, $user->personalData->last_name, userId: $userId);
    }

    /**
     * The internal referent with the catalogue's name, created once when missing.
     *
     * @param  array{first_name: string, last_name: string, type: string}  $entry
     */
    private function named(array $entry, User $actor): int
    {
        $key = 'named:'.$entry['first_name'].' '.$entry['last_name'];

        return $this->resolved[$key] ??= (int) (Referent::query()
            ->where('name', $entry['first_name'].' '.$entry['last_name'])
            ->where('contact_scope', ReferentContactScopeEnum::Internal)
            ->value('id')
            ?? $this->createInternal($actor, $entry['first_name'], $entry['last_name'], typeId: ReferentType::query()->where('name', $entry['type'])->value('id')));
    }

    private function createInternal(User $actor, ?string $firstName, ?string $lastName, ?int $userId = null, ?int $typeId = null): int
    {
        $referent = $this->referents->create(
            $actor,
            new CreateReferentData(referentTypeId: $typeId, contactScope: ReferentContactScopeEnum::Internal->value, notes: null, userId: $userId),
            new ProfileData(card: new CreatePersonalData(type: PersonalDataTypeEnum::Individual, firstName: $firstName, lastName: $lastName)),
        );
        $this->created++;

        return $referent->id;
    }
}
