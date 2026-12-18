<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders\Blocks;

/**
 * Which `filter_service` carries a block (spec 0464): the legacy adds one only for
 * these codes; every other code answers with the common keys alone.
 */
final class ServiceBlocks
{
    /** @var array<int, class-string<ServiceBlock>> */
    private const array BY_CODE = [
        2 => IsoBlock::class,
        3 => SoaBlock::class,
        6 => GdprBlock::class,
        7 => RecruitmentBlock::class,
        8 => ActiveLabourPolicyBlock::class,
        12 => TenderBlock::class,
        13 => PartnershipSiteBlock::class,
        16 => TrainingBlock::class,
    ];

    public static function for(?int $code): ?ServiceBlock
    {
        $class = $code === null ? null : (self::BY_CODE[$code] ?? null);

        return $class === null ? null : app($class);
    }
}
