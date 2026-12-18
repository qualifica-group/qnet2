<?php

declare(strict_types=1);

namespace App\Services\Wea\Customers;

use App\Enums\SiteTypeEnum;
use App\Models\Address;
use App\Services\Wea\Support\LegacyProvinceCatalog;
use App\Support\Geo\GeoNameLocalizer;
use Illuminate\Support\Collection;

/**
 * The address block of the legacy customer (`address` ... `nation_description`),
 * read from the card's legal seat; the other addresses only give `site_address`.
 */
final class CustomerLocation
{
    /**
     * @param  Collection<int, Address>  $addresses  with city, province and country loaded
     * @return array<string, mixed>
     */
    public static function fields(Collection $addresses): array
    {
        $seat = self::legalSeat($addresses);
        $province = LegacyProvinceCatalog::forProvince($seat?->province);
        $siteType = self::siteType($addresses);
        $nation = self::nationName($seat);

        return [
            'address' => self::html($seat, $province['sigla'] ?? null),
            'address_line' => self::text($seat?->line1),
            'site_address' => $siteType,
            'site_address_label' => CustomerLegacyMaps::SITE_LABELS[$siteType],
            'address2' => self::text($seat?->line2),
            'city' => self::text(GeoNameLocalizer::toItalian($seat?->city?->name)),
            'zip' => self::text($seat?->postal_code),
            'province_id' => $province['sigla'] ?? null,
            'province_row_id' => $province['id'] ?? null,
            'province_sigla' => $province['sigla'] ?? null,
            'province_name' => $province['provincia'] ?? null,
            'province' => $province,
            'nation_id' => $seat?->country?->iso2 === CustomerLegacyMaps::ITALY_ISO2 ? CustomerLegacyMaps::ITALY_NATION_ID : null,
            'nation' => $nation,
            'nation_description' => $nation,
        ];
    }

    /**
     * @param  Collection<int, Address>  $addresses
     */
    private static function legalSeat(Collection $addresses): ?Address
    {
        $seats = $addresses->filter(static fn (Address $address): bool => $address->site_type === SiteTypeEnum::LegalSeat);

        return $seats->firstWhere('is_primary', true) ?? $seats->first();
    }

    /**
     * The legacy type of the latest extra address, the registered office when there is none.
     *
     * @param  Collection<int, Address>  $addresses
     */
    private static function siteType(Collection $addresses): int
    {
        $latest = $addresses
            ->filter(static fn (Address $address): bool => isset(CustomerLegacyMaps::SITE_CODES[$address->site_type?->value]))
            ->sortByDesc('id')
            ->first();

        return $latest === null ? CustomerLegacyMaps::SITE_LEGAL : CustomerLegacyMaps::SITE_CODES[$latest->site_type->value];
    }

    /** `Company::getAddressAttribute`: street, line break, then "zip - city (sigla)". */
    private static function html(?Address $seat, ?string $sigla): string
    {
        $street = (string) $seat?->line1;
        $html = $street === '' ? '' : ucfirst($street).'<br>';

        return $html.$seat?->postal_code.' - '.GeoNameLocalizer::toItalian($seat?->city?->name).' ('.$sigla.')';
    }

    private static function nationName(?Address $seat): ?string
    {
        return GeoNameLocalizer::toItalian($seat?->country?->name);
    }

    private static function text(?string $value): ?string
    {
        return $value === null || $value === '' ? null : $value;
    }
}
