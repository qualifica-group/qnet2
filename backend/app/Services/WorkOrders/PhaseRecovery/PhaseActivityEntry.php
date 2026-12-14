<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\PhaseRecovery;

use Carbon\CarbonImmutable;

/**
 * One activity-log entry of a commessa that bears on its phase (spec 0459,
 * D-7): its birth, a forced closure or reopening, a change of the
 * Responsabili, a change of the "Stato lavorazione". `old`/`new` are the
 * entry's `properties.old`/`properties.attributes`.
 */
final readonly class PhaseActivityEntry
{
    public const string CREATED = 'created';

    public const string FORCE_CLOSE = 'force_close';

    public const string SUPERVISORS = 'supervisors';

    public const string STATUS = 'status';

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function __construct(
        public int $id,
        public int $workOrderId,
        public CarbonImmutable $at,
        public ?int $causerId,
        public string $kind,
        public array $old,
        public array $new,
    ) {}

    /**
     * The supervisor ids before (`old`) or after (`new`) the change.
     *
     * @param  array<string, mixed>  $values
     * @return array<int, int>
     */
    public static function supervisorIds(array $values): array
    {
        return array_map(intval(...), (array) ($values[self::SUPERVISORS] ?? []));
    }
}
