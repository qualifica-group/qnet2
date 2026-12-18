<?php

declare(strict_types=1);

namespace App\Services\Wea\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Formats shared by every WeA endpoint (spec 0464, D-2/D-3/D-4): values written
 * the way the legacy QNet v2 API serialized them.
 */
final class LegacyFormat
{
    /** Mark qnet-2 puts in front of the names of deactivated legacy records. */
    public const string OLD_MARK = '[OLD] ';

    public const string ORIGIN_LEGACY = 'legacy';

    public const string ORIGIN_QNET2 = 'qnet2';

    /** Date cast `date:d-m-Y` of the legacy models. */
    public const string DATE_DMY = 'd-m-Y';

    /** DATE column or DATE_FORMAT(%Y-%m-%d) of the legacy queries. */
    public const string DATE_YMD = 'Y-m-d';

    /** A name without the qnet-2 `[OLD] ` mark: the legacy never had it. */
    public static function name(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        return str_starts_with($name, self::OLD_MARK) ? substr($name, strlen(self::OLD_MARK)) : $name;
    }

    /** "legacy" for a migrated record (it has an old_id), "qnet2" for one born in qnet-2. */
    public static function origin(?int $oldId): string
    {
        return $oldId === null ? self::ORIGIN_QNET2 : self::ORIGIN_LEGACY;
    }

    public static function date(DateTimeInterface|string|null $date, string $format): ?string
    {
        if ($date === null || $date === '') {
            return null;
        }

        return Carbon::parse($date)->format($format);
    }

    /** Eloquent's default `created_at`/`updated_at` JSON: UTC, "2025-01-02T09:00:00.000000Z". */
    public static function timestamp(?DateTimeInterface $date): ?string
    {
        return $date === null ? null : Carbon::instance($date)->toJSON();
    }
}
