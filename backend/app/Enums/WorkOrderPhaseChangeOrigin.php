<?php

namespace App\Enums;

use App\Enums\Attributes\Label;
use App\Enums\Concerns\HasMeta;

/**
 * Where the moment of a commessa phase change comes from (spec 0459, D-2), so
 * a report can tell a recorded date from a reconstructed one. The labels are a
 * server-side fallback: the frontend localizes `enums.work_order_phase_change_origin`.
 */
enum WorkOrderPhaseChangeOrigin: string
{
    use HasMeta;

    /** Recorded by qnet-2 when the change happened. */
    #[Label('Recorded')]
    case App = 'app';

    /** Rebuilt from the qnet-2 activity log. */
    #[Label('Recovered')]
    case Recovered = 'recovered';

    /** From the legacy QNet activity log. */
    #[Label('Legacy history')]
    case LegacyLog = 'legacy_log';

    /** From a legacy QNet date field: a day, no time. */
    #[Label('Legacy date')]
    case LegacyDate = 'legacy_date';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
