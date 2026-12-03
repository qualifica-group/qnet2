<?php

declare(strict_types=1);

namespace App\RequestManagement;

use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\User;
use App\Services\RequestManagement\RequestOperationalHistory;
use App\Services\RequestManagement\RequestOperatorWriter;
use App\Support\ManagerPositions;
use Illuminate\Validation\ValidationException;

/**
 * Brings people mentioned in a request's note into the note's Offerta as
 * Gestori Account (spec 0441 D-1..D-4): the free slots other than the
 * Operatore, all or nothing, written through the module's own team writer and
 * recorded in the operational history like a work panel edit.
 */
final class RequestMentionEnlister
{
    public function __construct(private readonly RequestOperatorWriter $operatorWriter) {}

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, int> the ids genuinely added to the Offerta's team
     *
     * @throws ValidationException on `mentions`: general note, or no free slot left
     */
    public function enlist(Opportunity $opportunity, array $userIds, User $actor, ?int $quoteId): array
    {
        // Step 1: a general note has no team to join (D-2).
        if ($quoteId === null) {
            throw ValidationException::withMessages([
                'mentions' => [__('To mention someone who cannot see this request, address the note to an offer.')],
            ]);
        }

        $quote = Quote::query()->where('opportunity_id', $opportunity->getKey())->findOrFail($quoteId);

        // Step 2: the newcomers take the free slots other than the Operatore (D-1, D-4).
        $positions = ManagerPositions::positionsOf($quote->managers()->get());
        $newcomers = array_values(array_diff($userIds, array_keys($positions)));

        if ($newcomers === []) {
            return [];
        }

        $positions += $this->placeNewcomers($newcomers, array_values($positions), ManagerPositions::MAX);

        // Step 3: Gestori of the Opportunity first, so the writer's own
        // promotion never lands them on the Opportunity's Operatore slot.
        $this->joinOpportunity($opportunity, $newcomers);

        $changed = [];
        $old = [];
        $attached = $this->operatorWriter->applySlots($quote, $this->toSlots($positions), $changed, $old);

        // Step 4: the same operational history entry a work panel edit writes.
        RequestOperationalHistory::record($opportunity, $actor, $changed, $old);

        return array_map('intval', array_keys($attached));
    }

    /**
     * Each newcomer on the first free position that is not the Operatore.
     *
     * @param  array<int, int>  $newcomers
     * @param  array<int, int>  $taken  occupied positions
     * @param  int|null  $max  the cap, null for none
     * @return array<int, int> userId => position
     *
     * @throws ValidationException when $max is reached
     */
    private function placeNewcomers(array $newcomers, array $taken, ?int $max): array
    {
        $placed = [];
        $position = 1;

        foreach ($newcomers as $userId) {
            while ($position === ManagerPositions::OPERATOR || in_array($position, $taken, true)) {
                $position++;
            }

            if ($max !== null && $position > $max) {
                throw ValidationException::withMessages([
                    'mentions' => [__("The offer's Gestori Account are full (max :max): :users cannot be added.", [
                        'max' => $max,
                        'users' => User::query()->whereIn('id', $newcomers)->orderBy('name')->pluck('name')->implode(', '),
                    ])],
                ]);
            }

            $placed[$userId] = $position;
            $taken[] = $position;
        }

        return $placed;
    }

    /**
     * @param  array<int, int>  $newcomers
     */
    private function joinOpportunity(Opportunity $opportunity, array $newcomers): void
    {
        $current = ManagerPositions::positionsOf($opportunity->managers()->get());
        $missing = array_values(array_diff($newcomers, array_keys($current)));

        foreach ($this->placeNewcomers($missing, array_values($current), null) as $userId => $position) {
            $opportunity->managers()->attach($userId, ['position' => $position]);
        }

        $opportunity->unsetRelation('managers');
    }

    /**
     * userId => position as the ordered, gap-aware slot list the writer consumes.
     *
     * @param  array<int, int>  $positions
     * @return array<int, int|null>
     */
    private function toSlots(array $positions): array
    {
        $slots = array_fill(0, max($positions), null);

        foreach ($positions as $userId => $position) {
            $slots[$position - 1] = $userId;
        }

        return $slots;
    }
}
