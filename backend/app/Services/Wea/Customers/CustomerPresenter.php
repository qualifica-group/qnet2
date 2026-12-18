<?php

declare(strict_types=1);

namespace App\Services\Wea\Customers;

use App\Enums\ContactTypeEnum;
use App\Models\Contact;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\Tag;
use App\Services\Wea\Support\LegacyFormat;
use Illuminate\Support\Collection;

/**
 * One customer as the legacy `CompanyResource` serialized it (spec 0464, D-2/D-3),
 * plus `qnet2_id` and `origine`. Keys, order and JSON types are the legacy ones; a
 * key qnet-2 has no data for keeps the empty value the legacy would give.
 */
final class CustomerPresenter
{
    /**
     * @param  list<Tag>  $tags
     * @param  int  $logEntries  activity log entries of the registry (legacy `log_notes_count`)
     * @return array<string, mixed>
     */
    public function present(Registry $registry, array $tags, int $logEntries): array
    {
        $card = $registry->personalData;
        $contacts = $card?->contacts ?? new Collection;
        $managers = $registry->managers->values();
        $oldId = $registry->old_id;
        $primary = $registry->primaryReferent;
        $secondary = $registry->secondaryReferent;

        return [
            'id' => $oldId,
            'name' => LegacyFormat::name($registry->name),
            'email' => CustomerContacts::primary($contacts, ContactTypeEnum::Email),
            'pec' => CustomerContacts::primary($contacts, ContactTypeEnum::Pec),
            'phone' => CustomerContacts::primary($contacts, ContactTypeEnum::Phone),
            'phone2' => CustomerContacts::secondaryPhone($contacts),
            'fax' => CustomerContacts::primary($contacts, ContactTypeEnum::Fax),
            'fiscalcode' => $card?->tax_code,
            'piva' => $card?->vat_number,
            'gruppo_iva' => $registry->vat_group,
            'source_id' => $registry->source?->name,
            'sdi' => $card?->sdi_code,
            ...CustomerLocation::fields($card?->addresses ?? new Collection),
            'website' => CustomerContacts::primary($contacts, ContactTypeEnum::Website),
            'employees' => null,
            'number_of_employees' => $registry->employee_count,
            'responsible' => LegacyFormat::name($primary?->name),
            'responsible_phone' => $this->responsibleChannel($contacts, 1, $primary, ContactTypeEnum::Phone),
            'responsible_email' => $this->responsibleChannel($contacts, 1, $primary, ContactTypeEnum::Email),
            'responsible2' => LegacyFormat::name($secondary?->name),
            'responsible2_phone' => $this->responsibleChannel($contacts, 2, $secondary, ContactTypeEnum::Phone),
            'responsible2_email' => $this->responsibleChannel($contacts, 2, $secondary, ContactTypeEnum::Email),
            'service_id' => null,
            'is_supplier' => (bool) $registry->is_supplier,
            'is_private' => false,
            'note' => $this->blank($registry->general_notes),
            'ateco_ids' => [],
            'codici_ateco' => '',
            'sector_ea' => $this->sectors($registry),
            'comunicazione_email' => null,
            ...$this->agreement($registry),
            ...$this->sizeClass($registry),
            'assigned_id' => $managers->get(0)?->old_id,
            'assigned' => CustomerPeople::user($managers->get(0)),
            'assigned2_id' => $managers->get(1)?->old_id,
            'assigned2' => CustomerPeople::user($managers->get(1)),
            'commercial_supervisor_id' => $registry->supervisor?->old_id,
            'commercial_supervisor_text' => null,
            'commercial_supervisor' => CustomerPeople::user($registry->supervisor),
            'assigned_by' => null,
            'assigned_by_user' => null,
            ...$this->referentFields('agent', $registry->commercial),
            ...$this->referentFields('signaler', $registry->reporter),
            'tag' => collect($tags)->map(static fn (Tag $tag): string => (string) LegacyFormat::name($tag->name))->filter()->implode(' - '),
            'tag_ids' => collect($tags)->map(static fn (Tag $tag): ?int => $tag->old_id)->filter(static fn (?int $id): bool => $id !== null)->values()->all(),
            'log_notes_count' => $logEntries,
            'created_at' => LegacyFormat::timestamp($registry->created_at),
            'updated_at' => LegacyFormat::timestamp($registry->updated_at),
            'qnet2_id' => $registry->id,
            'origine' => LegacyFormat::origin($oldId),
        ];
    }

    /**
     * Referente 1/2: the linked referent's channel, else the one the migration left on the registry card.
     *
     * @param  Collection<int, Contact>  $cardContacts
     */
    private function responsibleChannel(Collection $cardContacts, int $slot, ?Referent $referent, ContactTypeEnum $type): ?string
    {
        return CustomerContacts::ofPerson($referent?->personalData?->contacts ?? new Collection, $type)
            ?? CustomerContacts::responsibleChannel($cardContacts, $slot, $type);
    }

    private function sectors(Registry $registry): ?string
    {
        $names = $registry->sectors->pluck('name')->filter()->implode(',');

        return $names === '' ? null : $names;
    }

    /**
     * @return array{agreement_status: ?int, agreement_status_label: ?string, note_convenzione: ?string}
     */
    private function agreement(Registry $registry): array
    {
        $code = $registry->agreement_status === null ? null : CustomerLegacyMaps::AGREEMENT_CODES[$registry->agreement_status->value];

        return [
            'agreement_status' => $code,
            'agreement_status_label' => $code === null ? null : CustomerLegacyMaps::AGREEMENT_LABELS[$code],
            'note_convenzione' => $this->blank($registry->agreement_notes),
        ];
    }

    /**
     * @return array{size_class: ?string, size_class_label: ?string}
     */
    private function sizeClass(Registry $registry): array
    {
        $size = $registry->size_class === null ? null : CustomerLegacyMaps::SIZE_CLASSES[$registry->size_class->value];

        return ['size_class' => $size, 'size_class_label' => $size === null ? null : CustomerLegacyMaps::SIZE_LABELS[$size]];
    }

    /**
     * @return array<string, mixed>
     */
    private function referentFields(string $prefix, ?Referent $referent): array
    {
        $ref = CustomerPeople::referent($referent);

        return [
            $prefix.'_id' => $referent?->old_id,
            $prefix => $ref,
            $prefix.'_full_name' => $ref === null ? null : CustomerPeople::referentFullName($ref['name'], $ref['last_name']),
        ];
    }

    private function blank(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : $value;
    }
}
