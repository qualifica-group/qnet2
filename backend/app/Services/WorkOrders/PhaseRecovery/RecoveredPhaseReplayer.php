<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\PhaseRecovery;

use App\Enums\WorkOrderStatus;
use App\Enums\WorkOrderWorkPhase;
use Carbon\CarbonImmutable;

/**
 * Replays the qnet-2 history of one commessa with the rules of
 * WorkOrderWorkPhaseTracker (spec 0459, D-7) and returns the phase changes it
 * implies, oldest first. A commessa from the legacy starts on the last phase
 * its legacy history reached (unknown without one), one born in qnet-2 on its
 * birth; an unknown `from` takes the phase the rule presupposes.
 */
final class RecoveredPhaseReplayer
{
    /** Seconds after a forced closure within which its "Stato lavorazione" change is logged. */
    private const int STATUS_WINDOW_SECONDS = 10;

    private const array CLOSED_PHASES = [WorkOrderWorkPhase::Completed, WorkOrderWorkPhase::Cancelled];

    private ?WorkOrderWorkPhase $phase = null;

    private ?WorkOrderWorkPhase $beforeTermination = null;

    /** @var array<int, RecoveredPhaseChange> */
    private array $changes = [];

    /**
     * @param  array<int, WorkOrderStatus>  $statusGroups  workflow status id => group
     * @param  array{terminated: array<int, string>, cancelled: array<int, string>}  $contractReasons
     */
    public function __construct(
        private readonly WorkOrderActivityTimeline $timeline,
        private readonly bool $bornInQnet2,
        private readonly WorkOrderWorkPhase $currentPhase,
        private readonly array $statusGroups,
        private readonly array $contractReasons,
        ?WorkOrderWorkPhase $legacyPhase,
    ) {
        $this->phase = $bornInQnet2 ? null : $legacyPhase;
    }

    /**
     * @param  array<int, array{id: int, at: CarbonImmutable, causer: ?int}>  $contractCancellations
     * @return array<int, RecoveredPhaseChange>
     */
    public function replay(array $contractCancellations): array
    {
        // Step 1: the commessa's own entries and its contract cancellations, in time order
        $events = [
            ...array_map(static fn (PhaseActivityEntry $entry): array => ['at' => $entry->at, 'entry' => $entry], $this->timeline->entries),
            ...array_map(static fn (array $cancellation): array => ['at' => $cancellation['at'], 'cancellation' => $cancellation], $contractCancellations),
        ];
        usort($events, static fn (array $a, array $b): int => $a['at'] <=> $b['at']);

        // Step 2: apply the tracker's rules one event at a time
        foreach ($events as $event) {
            if (isset($event['cancellation'])) {
                $this->cancelledByContract($event['cancellation']);

                continue;
            }

            $entry = $event['entry'];
            match ($entry->kind) {
                PhaseActivityEntry::CREATED => $this->born($entry),
                PhaseActivityEntry::SUPERVISORS => $this->supervisorsChanged($entry),
                PhaseActivityEntry::FORCE_CLOSE => $entry->new['is_force_closed'] ? $this->forceClosed($entry) : $this->reopened($entry),
                default => null,
            };
        }

        return $this->changes;
    }

    private function born(PhaseActivityEntry $entry): void
    {
        if (! $this->bornInQnet2) {
            return;
        }

        $this->move($entry, null, WorkOrderWorkPhase::ToPlan, '');

        if ((bool) ($entry->new['is_force_closed'] ?? false)) {
            $this->move($entry, WorkOrderWorkPhase::ToPlan, $this->closingPhase($entry->at), ':close');
        } elseif ($this->timeline->hadSupervisorsAt($entry->at)) {
            $this->move($entry, WorkOrderWorkPhase::ToPlan, WorkOrderWorkPhase::InProgress, ':start');
        }
    }

    private function supervisorsChanged(PhaseActivityEntry $entry): void
    {
        $before = PhaseActivityEntry::supervisorIds($entry->old);
        $added = array_diff(PhaseActivityEntry::supervisorIds($entry->new), $before);
        $startsUnknown = $this->phase === null && $before === [] && ! $this->timeline->wasForceClosedAt($entry->at->subSecond());

        if ($added !== [] && ($this->phase === WorkOrderWorkPhase::ToPlan || $startsUnknown)) {
            $this->move($entry, WorkOrderWorkPhase::ToPlan, WorkOrderWorkPhase::InProgress, '');
        }
    }

    private function forceClosed(PhaseActivityEntry $entry): void
    {
        $reason = (string) ($entry->new['force_close_reason'] ?? '');
        $open = $this->timeline->hadSupervisorsAt($entry->at) ? WorkOrderWorkPhase::InProgress : WorkOrderWorkPhase::ToPlan;

        if (in_array($reason, $this->contractReasons['terminated'], true)) {
            $this->beforeTermination = $this->phase ?? $open;
            $this->move($entry, $this->beforeTermination, WorkOrderWorkPhase::Terminated, '');

            return;
        }

        $to = match (true) {
            in_array($reason, $this->contractReasons['cancelled'], true) => WorkOrderWorkPhase::Cancelled,
            // The phase a closed commessa holds now was set from its final "Stato lavorazione": the last closure ends there.
            $this->timeline->isFinalClosure($entry) && in_array($this->currentPhase, self::CLOSED_PHASES, true) => $this->currentPhase,
            default => $this->closingPhase($entry->at),
        };
        $this->move($entry, $this->phase ?? $open, $to, '');
    }

    private function reopened(PhaseActivityEntry $entry): void
    {
        $previousReason = (string) ($entry->old['force_close_reason'] ?? '');

        if (in_array($previousReason, $this->contractReasons['terminated'], true)) {
            $this->move($entry, WorkOrderWorkPhase::Terminated, $this->beforeTermination ?? WorkOrderWorkPhase::ToPlan, '');
            $this->beforeTermination = null;

            return;
        }

        $from = $this->phase ?? $this->closingPhase($entry->at->subSecond(), withinWindow: false);
        $to = $this->timeline->hadSupervisorsAt($entry->at) ? WorkOrderWorkPhase::InProgress : WorkOrderWorkPhase::ToPlan;
        $this->move($entry, $from, $to, '');
    }

    /**
     * "Annullato" cancels every commessa of the contract: the open ones through a logged forced closure
     * (handled as such), the ones already completed silently, rebuilt here.
     *
     * @param  array{id: int, at: CarbonImmutable, causer: ?int}  $cancellation
     */
    private function cancelledByContract(array $cancellation): void
    {
        $at = $cancellation['at'];
        $phaseThen = $this->phase
            ?? ($this->timeline->wasForceClosedAt($at->subSecond()) ? $this->closingPhase($at, withinWindow: false) : null);

        if ($phaseThen !== WorkOrderWorkPhase::Completed || $this->timeline->hasForcedClosureAround($at, 2 * self::STATUS_WINDOW_SECONDS)) {
            return;
        }

        $this->changes[] = new RecoveredPhaseChange(
            "recovered:{$cancellation['id']}:{$this->timeline->workOrderId}",
            WorkOrderWorkPhase::Completed,
            WorkOrderWorkPhase::Cancelled,
            $at,
            $cancellation['causer'],
        );
        $this->phase = WorkOrderWorkPhase::Cancelled;
    }

    /** Completed on a positive "Stato lavorazione", cancelled otherwise (WorkOrderWorkPhaseTracker::closingPhase). */
    private function closingPhase(CarbonImmutable $at, bool $withinWindow = true): WorkOrderWorkPhase
    {
        $statusId = $withinWindow ? $this->timeline->statusAt($at->addSeconds(self::STATUS_WINDOW_SECONDS)) : $this->timeline->statusAt($at);

        return ($this->statusGroups[$statusId] ?? null) === WorkOrderStatus::Completed
            ? WorkOrderWorkPhase::Completed
            : WorkOrderWorkPhase::Cancelled;
    }

    private function move(PhaseActivityEntry $entry, ?WorkOrderWorkPhase $from, WorkOrderWorkPhase $to, string $suffix): void
    {
        if ($from !== $to) {
            $this->changes[] = new RecoveredPhaseChange("recovered:{$entry->id}{$suffix}", $from, $to, $entry->at, $entry->causerId);
        }

        $this->phase = $to;
    }
}
