<?php

declare(strict_types=1);

namespace App\Services\Wea\Customers;

use App\Enums\AgreementStatusEnum;
use App\Enums\SiteTypeEnum;
use App\Enums\SizeClassEnum;

/**
 * Codes and labels of the legacy `/customers` response (spec 0464, D-3), keyed by
 * the qnet-2 enum value they stand for.
 */
final class CustomerLegacyMaps
{
    /** Legacy `stato_convenzione` code => label (CompanyResource::STATO_CONVENZIONE_LABELS). */
    public const array AGREEMENT_LABELS = [
        1 => 'In Trattativa',
        2 => 'Esito Negativo',
        3 => 'Convenzionato',
    ];

    /** qnet-2 agreement status => legacy `stato_convenzione` code. */
    public const array AGREEMENT_CODES = [
        AgreementStatusEnum::Negotiating->value => 1,
        AgreementStatusEnum::Rejected->value => 2,
        AgreementStatusEnum::Agreed->value => 3,
    ];

    /** qnet-2 size class => legacy `classe_dimensionale`. */
    public const array SIZE_CLASSES = [
        SizeClassEnum::Micro->value => 'micro',
        SizeClassEnum::Small->value => 'piccola',
        SizeClassEnum::Medium->value => 'media',
        SizeClassEnum::Large->value => 'grande',
    ];

    /** Legacy `classe_dimensionale` => label (Company::getSizes). */
    public const array SIZE_LABELS = [
        'micro' => 'Micro',
        'piccola' => 'Piccola',
        'media' => 'Media',
        'grande' => 'Grande',
    ];

    /** Legacy `CompanyAddressTypeEnum` of the registered office, the default `site_address`. */
    public const int SITE_LEGAL = -1;

    /** qnet-2 site type => legacy `CompanyAddressTypeEnum` value. */
    public const array SITE_CODES = [
        SiteTypeEnum::Delivery->value => 1,
        SiteTypeEnum::Billing->value => 2,
        SiteTypeEnum::OperationalSite->value => 3,
    ];

    /** Legacy `CompanyAddressTypeEnum` value => label. */
    public const array SITE_LABELS = [
        -1 => 'Registered Office',
        1 => 'Delivery',
        2 => 'Billing',
        3 => 'Operational Site',
    ];

    /** `nations.id` of Italy in the legacy; no other nation id can be recovered. */
    public const int ITALY_NATION_ID = 118;

    public const string ITALY_ISO2 = 'IT';

    /** Label prefix of the registry contacts migrated from the legacy "Referente N" columns. */
    public const string RESPONSIBLE_LABEL = 'Referente ';
}
