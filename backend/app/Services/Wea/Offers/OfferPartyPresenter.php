<?php

declare(strict_types=1);

namespace App\Services\Wea\Offers;

use App\Enums\ContactTypeEnum;
use App\Models\PersonalData;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\User;
use App\Services\Wea\Support\LegacyFormat;
use Illuminate\Database\Eloquent\Model;

/**
 * The people and companies an offer embeds, in the shape of the legacy relations
 * (`customer`, `contact`, `commerciale`, `supplier`...): `id` is the legacy id, null for a
 * record born in qnet-2 (spec 0464, D-2).
 */
final class OfferPartyPresenter
{
    public function oldId(?Model $model): ?int
    {
        $oldId = $model?->getAttribute('old_id');

        return $oldId === null ? null : (int) $oldId;
    }

    /**
     * @return array{id: int|null, name: string|null, city: string|null, phone: string|null, email: string|null}|null
     */
    public function customer(?Registry $registry): ?array
    {
        if ($registry === null) {
            return null;
        }

        return [
            'id' => $this->oldId($registry),
            'name' => LegacyFormat::name($registry->name),
            'city' => $this->city($registry->personalData),
            'phone' => $this->contactValue($registry->personalData, ContactTypeEnum::Phone),
            'email' => $this->contactValue($registry->personalData, ContactTypeEnum::Email),
        ];
    }

    /**
     * The legacy `supplier` is a `Company` selected on id, name and city: its six
     * serialized accessors are null there.
     *
     * @return array<string, mixed>|null
     */
    public function supplier(?Registry $registry): ?array
    {
        if ($registry === null) {
            return null;
        }

        return [
            'id' => $this->oldId($registry),
            'name' => LegacyFormat::name($registry->name),
            'city' => $this->city($registry->personalData),
            'assigned' => null,
            'assigned2' => null,
            'supervisore' => null,
            'commerciale' => null,
            'segnalatore' => null,
            'address_line' => null,
        ];
    }

    /**
     * @return array{id: int|null, name: string|null, last_name: string|null, email: string|null, phone: string|null}|null
     */
    public function contact(?Referent $referent): ?array
    {
        if ($referent === null) {
            return null;
        }

        return [
            ...$this->person($referent),
            'email' => $this->contactValue($referent->personalData, ContactTypeEnum::Email),
            'phone' => $this->contactValue($referent->personalData, ContactTypeEnum::Phone),
        ];
    }

    /**
     * @return array{id: int|null, name: string|null, last_name: string|null}|null
     */
    public function person(Referent|User|null $person): ?array
    {
        if ($person === null) {
            return null;
        }

        return [
            'id' => $this->oldId($person),
            'name' => LegacyFormat::name($person->personalData?->first_name ?? $person->name),
            'last_name' => $person->personalData?->last_name,
        ];
    }

    private function city(?PersonalData $card): ?string
    {
        $addresses = $card?->addresses;
        $address = $addresses?->firstWhere('is_primary', true) ?? $addresses?->first();

        return $address?->city?->name;
    }

    /** The primary channel of the type, else the first one. */
    private function contactValue(?PersonalData $card, ContactTypeEnum $type): ?string
    {
        $channels = $card?->contacts->filter(static fn ($contact): bool => $contact->type === $type);
        $channel = $channels?->firstWhere('is_primary', true) ?? $channels?->first();

        return $channel?->value;
    }
}
