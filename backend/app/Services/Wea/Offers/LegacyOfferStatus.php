<?php

declare(strict_types=1);

namespace App\Services\Wea\Offers;

use App\Enums\WorkflowStatusGroup;
use App\Models\Contract;
use App\Models\Quote;
use App\Models\QuoteWorkflowStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Rebuilds the legacy `quotations.status_quotation` (0-6, 8) of an offer from its
 * qnet-2 workflow status and contract: the inverse of the migration (spec 0189 G-6/G-7,
 * `LegacyQuoteOutcome` in the legacy, `LegacyQuoteStatusResolver` here).
 *
 * The inverse is not one-to-one: the legacy statuses 0 (presented, whatever its phase)
 * and 6 (accepted by the client) both landed on a pending status, and qnet-2 keeps no
 * trace of which. The rule: open and pending statuses give 0, the `validated` group
 * gives 6. A won offer follows its contract status; without a contract it is 1.
 * The same rules back the `status_quotation` filter (applyFilter).
 */
final class LegacyOfferStatus
{
    public const int PRESENTED = 0;

    public const int ACCEPTED_BY_CLIENT = 6;

    public const int DECLINED = 5;

    public const int TERMINATED = 8;

    private const int WON_WITHOUT_CONTRACT = 1;

    /** Contract status `system_key` -> legacy code. */
    private const array CODE_BY_CONTRACT_KEY = [
        'new' => 1,
        'suspended' => 2,
        'validated' => 3,
        'cancelled' => self::DECLINED,
        'terminated' => self::TERMINATED,
    ];

    /** Contract status name -> legacy code (the names the migration writes, spec 0189 G-7). */
    private const array CODE_BY_CONTRACT_NAME = [
        'Da validare' => 1,
        'Programmato' => 2,
        'Da programmare' => 3,
        'In scadenza' => 4,
    ];

    /** Legacy phases (`fases.id`) of an opportunity. */
    private const int PHASE_NEW = 1;

    private const int PHASE_OFFER_SENT = 4;

    private const int PHASE_LOST = 6;

    private const int PHASE_PROFORMA_WAIT = 5;

    private const int PHASE_ACCEPTED = 7;

    private const int PHASE_CALL_BACK = 8;

    private const int PHASE_STAND_BY = 11;

    private const array CALL_BACK_NAMES = ['da richiamare', '[old] da richiamare'];

    private const array STAND_BY_NAMES = ['stand-by', '[old] stand-by', 'in standby', 'rimandata'];

    /** The contract must be loaded with its `contractStatus`. */
    public function code(?QuoteWorkflowStatus $status, ?Contract $contract): int
    {
        return match ($status?->group) {
            WorkflowStatusGroup::ClosedWon => $this->wonCode($contract),
            WorkflowStatusGroup::ClosedLost => self::DECLINED,
            WorkflowStatusGroup::Validated => self::ACCEPTED_BY_CLIENT,
            default => self::PRESENTED,
        };
    }

    /**
     * The legacy phase of an opportunity, from the workflow statuses of all its offers.
     * A won opportunity is "Accettato" once a pro-forma was requested for one of its offers
     * and "Attesa Pro-forma" before (the way the legacy data reads, not an exact inverse).
     *
     * @param  Collection<int, QuoteWorkflowStatus>  $statuses
     */
    public function opportunityPhase(Collection $statuses, bool $hasProforma): int
    {
        $groups = $statuses->map(static fn (QuoteWorkflowStatus $status): ?WorkflowStatusGroup => $status->group);

        return match (true) {
            $groups->contains(WorkflowStatusGroup::ClosedWon) => $hasProforma ? self::PHASE_ACCEPTED : self::PHASE_PROFORMA_WAIT,
            $groups->contains(WorkflowStatusGroup::Pending) => self::PHASE_OFFER_SENT,
            $this->hasName($statuses, self::CALL_BACK_NAMES) => self::PHASE_CALL_BACK,
            $this->hasName($statuses, self::STAND_BY_NAMES) => self::PHASE_STAND_BY,
            $groups->isNotEmpty() && $groups->every(static fn (?WorkflowStatusGroup $group): bool => $group === WorkflowStatusGroup::ClosedLost) => self::PHASE_LOST,
            default => self::PHASE_NEW,
        };
    }

    /**
     * @param  Builder<Quote>  $query
     */
    public function applyFilter(Builder $query, int $code): void
    {
        match ($code) {
            self::PRESENTED => $query->whereHas('quoteWorkflowStatus', static fn (Builder $status) => $status->whereIn('group', [WorkflowStatusGroup::Open->value, WorkflowStatusGroup::Pending->value])),
            self::ACCEPTED_BY_CLIENT => $query->whereHas('quoteWorkflowStatus', static fn (Builder $status) => $status->where('group', WorkflowStatusGroup::Validated->value)),
            self::DECLINED => $query->where(fn (Builder $declined) => $declined
                ->whereHas('quoteWorkflowStatus', static fn (Builder $status) => $status->where('group', WorkflowStatusGroup::ClosedLost->value))
                ->orWhere(fn (Builder $cancelled) => $this->won($cancelled)->whereHas('contract.contractStatus', fn (Builder $contract) => $this->contractIs($contract, self::DECLINED)))),
            default => $this->won($query)->where(fn (Builder $contract) => $this->contractCodeFilter($contract, $code)),
        };
    }

    private function wonCode(?Contract $contract): int
    {
        $status = $contract?->contractStatus;

        if ($status === null) {
            return self::WON_WITHOUT_CONTRACT;
        }

        return self::CODE_BY_CONTRACT_KEY[$status->system_key ?? ''] ?? self::CODE_BY_CONTRACT_NAME[$status->name] ?? self::WON_WITHOUT_CONTRACT;
    }

    /**
     * @param  Builder<Quote>  $query
     * @return Builder<Quote>
     */
    private function won(Builder $query): Builder
    {
        return $query->whereHas('quoteWorkflowStatus', static fn (Builder $status) => $status->where('group', WorkflowStatusGroup::ClosedWon->value));
    }

    /**
     * @param  Builder<Quote>  $query
     */
    private function contractCodeFilter(Builder $query, int $code): void
    {
        $query->whereHas('contract.contractStatus', fn (Builder $contract) => $this->contractIs($contract, $code));

        if ($code === self::WON_WITHOUT_CONTRACT) {
            $query->orWhereDoesntHave('contract');
        }
    }

    /**
     * @param  Builder<*>  $contractStatus
     */
    private function contractIs(Builder $contractStatus, int $code): void
    {
        $keys = array_keys(self::CODE_BY_CONTRACT_KEY, $code, true);
        $names = array_keys(self::CODE_BY_CONTRACT_NAME, $code, true);

        $contractStatus->where(static fn (Builder $any) => $any->whereIn('system_key', $keys)->orWhereIn('name', $names));
    }

    /**
     * @param  Collection<int, QuoteWorkflowStatus>  $statuses
     * @param  list<string>  $names
     */
    private function hasName(Collection $statuses, array $names): bool
    {
        return $statuses->contains(static fn (QuoteWorkflowStatus $status): bool => in_array(mb_strtolower(trim($status->name)), $names, true));
    }
}
