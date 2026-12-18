<?php

declare(strict_types=1);

namespace App\Services\Wea\Customers;

use App\Enums\ContactTypeEnum;
use App\Enums\PersonalDataTypeEnum;
use App\Enums\SiteTypeEnum;
use App\Models\Address;
use App\Models\Contact;
use App\Models\CustomFieldValue;
use App\Models\PersonalData;
use App\Models\Province;
use App\Models\Registry;
use App\Models\Tag;
use App\Services\Wea\Support\LegacyProvinceCatalog;
use Illuminate\Database\Eloquent\Builder;

/**
 * The filtered, sorted list of customers (the legal-person registries) of the
 * `/api/wea/customers` page. Filters and sort keys come from allow-lists: nothing
 * of the input reaches the SQL as a column name.
 */
final class CustomerQuery
{
    private const string TAGS_CUSTOM_FIELD = 'tags';

    private const string REGISTRIES_ENTITY = 'registries';

    /** Contact kinds the legacy `search` looked into. */
    private const array SEARCHED_CONTACT_TYPES = [
        ContactTypeEnum::Email,
        ContactTypeEnum::Pec,
        ContactTypeEnum::Phone,
        ContactTypeEnum::Fax,
    ];

    /** Sort key => `registries` column, for the columns the registry holds itself. */
    private const array REGISTRY_SORT_COLUMNS = [
        'id' => 'registries.old_id',
        'name' => 'registries.name',
        'employees' => 'registries.employee_count',
        'is_supplier' => 'registries.is_supplier',
        'note' => 'registries.general_notes',
        'agreement_status' => 'registries.agreement_status',
        'note_convenzione' => 'registries.agreement_notes',
        'size_class' => 'registries.size_class',
        'created_at' => 'registries.created_at',
        'updated_at' => 'registries.updated_at',
    ];

    /** Sort key => `personal_data` column. */
    private const array CARD_SORT_COLUMNS = [
        'fiscalcode' => 'tax_code',
        'piva' => 'vat_number',
        'sdi' => 'sdi_code',
    ];

    /** Sort key => primary contact type. */
    private const array CONTACT_SORT_TYPES = [
        'email' => ContactTypeEnum::Email,
        'pec' => ContactTypeEnum::Pec,
        'phone' => ContactTypeEnum::Phone,
        'fax' => ContactTypeEnum::Fax,
        'website' => ContactTypeEnum::Website,
    ];

    /** Sort key => legal seat address column. */
    private const array ADDRESS_SORT_COLUMNS = [
        'address' => 'line1',
        'address2' => 'line2',
        'zip' => 'postal_code',
    ];

    /**
     * @return Builder<Registry>
     */
    public function build(CustomerListParams $params): Builder
    {
        $query = Registry::query()
            ->whereHas('personalData', static fn (Builder $card) => $card->where('type', PersonalDataTypeEnum::Company->value));

        $this->applyScalarFilters($query, $params);
        $this->applySearch($query, $params->search);
        $this->applyRelationFilters($query, $params);
        $this->applySort($query, $params->sortBy, $params->sortDirection);

        return $query;
    }

    /**
     * @param  Builder<Registry>  $query
     */
    private function applyScalarFilters(Builder $query, CustomerListParams $params): void
    {
        $query
            ->when($params->isSupplier !== null, fn (Builder $q) => $q->whereIn('registries.is_supplier', $params->isSupplier))
            ->when($params->agreementStatuses !== null, fn (Builder $q) => $q->whereIn('registries.agreement_status', $params->agreementStatuses))
            ->when($params->sizeClasses !== null, fn (Builder $q) => $q->whereIn('registries.size_class', $params->sizeClasses))
            ->when($params->createdAt !== null, fn (Builder $q) => $q->whereDate('registries.created_at', $params->createdAt))
            ->when($params->updatedAt !== null, fn (Builder $q) => $q->whereDate('registries.updated_at', $params->updatedAt));
    }

    /**
     * @param  Builder<Registry>  $query
     */
    private function applySearch(Builder $query, ?string $search): void
    {
        if ($search === null) {
            return;
        }

        $like = '%'.$search.'%';
        $contactTypes = array_map(static fn (ContactTypeEnum $type): string => $type->value, self::SEARCHED_CONTACT_TYPES);

        $query->where(function (Builder $q) use ($like, $contactTypes): void {
            $q->where('registries.name', 'like', $like)
                ->orWhereHas('personalData', function (Builder $card) use ($like, $contactTypes): void {
                    $card->where(function (Builder $inner) use ($like, $contactTypes): void {
                        $inner->where('tax_code', 'like', $like)
                            ->orWhere('vat_number', 'like', $like)
                            ->orWhereHas('contacts', fn (Builder $contacts) => $contacts->whereIn('type', $contactTypes)->where('value', 'like', $like))
                            ->orWhereHas('addresses', fn (Builder $addresses) => $addresses
                                ->where('line1', 'like', $like)
                                ->orWhere('postal_code', 'like', $like)
                                ->orWhereHas('city', fn (Builder $city) => $city->where('name', 'like', $like)));
                    });
                });
        });
    }

    /**
     * @param  Builder<Registry>  $query
     */
    private function applyRelationFilters(Builder $query, CustomerListParams $params): void
    {
        if ($params->assignedIds !== null) {
            $query->whereHas('managers', fn (Builder $managers) => $managers
                ->whereIn('users.old_id', $params->assignedIds)
                ->where('registry_user.position', 1));
        }

        if ($params->provinces !== null) {
            $provinceIds = Province::query()
                ->whereIn('name', LegacyProvinceCatalog::englishNamesForLegacyIds($params->provinces))
                ->pluck('id')
                ->all();

            $query->whereHas('personalData.addresses', fn (Builder $addresses) => $addresses
                ->where('site_type', SiteTypeEnum::LegalSeat->value)
                ->whereIn('province_id', $provinceIds));
        }

        if ($params->tags !== null) {
            $this->applyTagsFilter($query, $params->tags);
        }
    }

    /**
     * Tags live in the registries `tags` custom field (a list of qnet-2 tag ids).
     *
     * @param  Builder<Registry>  $query
     * @param  list<int>  $legacyTagIds
     */
    private function applyTagsFilter(Builder $query, array $legacyTagIds): void
    {
        $tagIds = Tag::query()->whereIn('old_id', $legacyTagIds)->pluck('id')->all();

        $query->whereIn('registries.id', CustomFieldValue::query()
            ->select('entity_id')
            ->where('entity_type', self::REGISTRIES_ENTITY)
            ->where(function (Builder $values) use ($tagIds): void {
                $values->whereRaw('1 = 0');

                foreach ($tagIds as $tagId) {
                    $values->orWhereJsonContains('values->'.self::TAGS_CUSTOM_FIELD, $tagId);
                }
            }));
    }

    /**
     * @param  Builder<Registry>  $query
     */
    private function applySort(Builder $query, string $sortBy, string $direction): void
    {
        // Customers born in qnet-2 have no legacy id: they follow the numbered ones either way.
        if ($sortBy === 'id') {
            $query->orderByRaw('registries.old_id is null');
        }

        $query->orderBy($this->sortExpression($sortBy), $direction)->orderBy('registries.id', $direction);
    }

    /**
     * @return Builder<*>|string a `registries` column or a correlated subquery, from the allow-lists above
     */
    private function sortExpression(string $sortBy): Builder|string
    {
        return match (true) {
            isset(self::REGISTRY_SORT_COLUMNS[$sortBy]) => self::REGISTRY_SORT_COLUMNS[$sortBy],
            isset(self::CARD_SORT_COLUMNS[$sortBy]) => $this->cardColumn(self::CARD_SORT_COLUMNS[$sortBy]),
            isset(self::CONTACT_SORT_TYPES[$sortBy]) => $this->primaryContactValue(self::CONTACT_SORT_TYPES[$sortBy]),
            isset(self::ADDRESS_SORT_COLUMNS[$sortBy]) => $this->legalSeatColumn(self::ADDRESS_SORT_COLUMNS[$sortBy]),
            default => 'registries.updated_at',
        };
    }

    /**
     * @return Builder<PersonalData>
     */
    private function cardColumn(string $column): Builder
    {
        return PersonalData::query()
            ->select($column)
            ->where('personable_type', (new Registry)->getMorphClass())
            ->whereColumn('personable_id', 'registries.id')
            ->limit(1);
    }

    /**
     * @return Builder<Contact>
     */
    private function primaryContactValue(ContactTypeEnum $type): Builder
    {
        return Contact::query()
            ->select('contacts.value')
            ->join('personal_data', 'personal_data.id', '=', 'contacts.contactable_id')
            ->where('contacts.contactable_type', (new PersonalData)->getMorphClass())
            ->where('personal_data.personable_type', (new Registry)->getMorphClass())
            ->whereColumn('personal_data.personable_id', 'registries.id')
            ->where('contacts.type', $type->value)
            ->where('contacts.is_primary', true)
            ->limit(1);
    }

    /**
     * @return Builder<Address>
     */
    private function legalSeatColumn(string $column): Builder
    {
        return Address::query()
            ->select('addresses.'.$column)
            ->join('personal_data', 'personal_data.id', '=', 'addresses.addressable_id')
            ->where('addresses.addressable_type', (new PersonalData)->getMorphClass())
            ->where('personal_data.personable_type', (new Registry)->getMorphClass())
            ->whereColumn('personal_data.personable_id', 'registries.id')
            ->where('addresses.site_type', SiteTypeEnum::LegalSeat->value)
            ->limit(1);
    }
}
