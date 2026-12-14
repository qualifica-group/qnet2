<?php

declare(strict_types=1);

namespace App\Services\WorkOrders;

use App\Enums\WorkOrderPhaseChangeOrigin;
use App\Enums\WorkOrderWorkPhase;
use App\Models\WorkOrder;
use App\Models\WorkOrderPhaseChange;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Writes the phase history of the commesse as the phase moves (spec 0459,
 * D-3): one row per real change, stamped now, by the acting user (none outside
 * a request). The legacy import runs muted: the true dates of what it brings
 * arrive from the legacy recovery, not from the moment of the import.
 */
final class WorkOrderPhaseChangeRecorder
{
    private const string TABLE = 'work_order_phase_changes';

    private static bool $muted = false;

    /**
     * Runs $callback without recording, restoring the previous state even when it throws.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public static function muted(Closure $callback): mixed
    {
        $previous = self::$muted;
        self::$muted = true;

        try {
            return $callback();
        } finally {
            self::$muted = $previous;
        }
    }

    /** The birth of a commessa: no previous phase. */
    public function born(WorkOrder $workOrder): void
    {
        $this->record($workOrder, null, $workOrder->work_phase);
    }

    public function record(WorkOrder $workOrder, ?WorkOrderWorkPhase $from, WorkOrderWorkPhase $to): void
    {
        if (self::$muted || $from === $to) {
            return;
        }

        WorkOrderPhaseChange::query()->create([
            'work_order_id' => $workOrder->getKey(),
            'from_phase' => $from,
            'to_phase' => $to,
            'changed_at' => now(),
            'changed_by' => Auth::id(),
            'origin' => WorkOrderPhaseChangeOrigin::App,
        ]);
    }

    /**
     * The changes of a bulk move (contract cancellation, termination, restore), in one insert.
     *
     * @param  array<int, array{work_order_id: int, from: ?string, to: string}>  $changes
     */
    public function recordMany(array $changes): void
    {
        $changes = array_filter($changes, static fn (array $change): bool => $change['from'] !== $change['to']);

        if (self::$muted || $changes === []) {
            return;
        }

        $now = now();
        $actorId = Auth::id();

        DB::table(self::TABLE)->insert(array_map(static fn (array $change): array => [
            'work_order_id' => $change['work_order_id'],
            'from_phase' => $change['from'],
            'to_phase' => $change['to'],
            'changed_at' => $now,
            'changed_by' => $actorId,
            'origin' => WorkOrderPhaseChangeOrigin::App->value,
            'created_at' => $now,
            'updated_at' => $now,
        ], array_values($changes)));
    }
}
