<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use App\Models\Contract;
use App\Models\Quote;
use App\Models\User;
use App\Notifications\ContractToValidateNotification;
use App\Services\Notifications\AssignmentNotifier;
use App\Support\Notifications\RecordDetails;
use App\Support\Notifications\SiteResponsibles;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Tells the contract validation managers of the offer's site that a new
 * contract is to be validated (spec 0463 D-1). Silent for system writes
 * (import, realign) and with nobody behind the write, like
 * TeamActivityNotifier; sent once the write is durable, actor excluded.
 * Only a manager who may open the contract hears of it (D-8): the email
 * carries the offer's card, which must not reach anyone outside its scope.
 */
final class ContractValidationNotifier
{
    /** The site responsibles who validate contracts. */
    public const array RESPONSIBLES = ['responsible_validation_contracts_id', 'responsible_validation_contracts_two_id'];

    public function created(Contract $contract, ?User $actor = null): void
    {
        // Step 1: system writes stay silent.
        $actor ??= Auth::user();

        if (AssignmentNotifier::isMuted() || ! $actor instanceof User) {
            return;
        }

        // Step 2: once the contract is durable, the managers of the site as they are then.
        DB::afterCommit(function () use ($contract, $actor): void {
            $recipients = User::query()
                ->whereKey(SiteResponsibles::userIds($contract, self::RESPONSIBLES))
                ->whereKeyNot($actor->id)
                ->where('is_active', true)
                ->get()
                ->filter(fn (User $recipient): bool => $recipient->can('view', $contract));

            if ($recipients->isEmpty()) {
                return;
            }

            /** @var Quote $quote */
            $quote = $contract->quote()->with('opportunity.registry')->firstOrFail();

            Notification::send($recipients, new ContractToValidateNotification(
                contractId: (int) $contract->id,
                quoteLabel: RecordDetails::labelFor($quote),
                customerName: $quote->opportunity?->registry?->name,
                actorName: $actor->name,
                details: RecordDetails::for($quote),
            ));
        });
    }
}
