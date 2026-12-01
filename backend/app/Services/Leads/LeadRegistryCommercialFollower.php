<?php

declare(strict_types=1);

namespace App\Services\Leads;

use App\Models\Lead;
use App\Models\Referent;
use App\Models\Registry;

/**
 * Richiesta utente 2026-11-30: when a lead gets an Operatore linked to a
 * Referent (`referents.user_id`, spec 0090), that Referent becomes the
 * Commerciale of the lead's anagrafica.
 *
 * The Commerciale follows only while it still mirrors the lead: empty, or
 * still the Referent of the lead's previous operator. A Commerciale chosen by
 * hand is never replaced; clearing the operator, or an operator with no
 * linked Referent, leaves the anagrafica alone. Eloquent update, so the
 * anagrafica's activity log records the change.
 */
final class LeadRegistryCommercialFollower
{
    /**
     * @param  array<int, int|null>  $previousOperatorByLead  lead id => its operator BEFORE the write (null on create)
     */
    public function follow(array $previousOperatorByLead): void
    {
        // Step 1: the leads whose operator genuinely moved onto someone.
        $leads = $this->movedLeads($previousOperatorByLead);

        if ($leads === []) {
            return;
        }

        // Step 2: the Referent linked to each operator involved, old and new.
        $referentByUser = $this->referentsOf([...array_column($leads, 'operator_id'), ...array_filter($previousOperatorByLead)]);
        $registries = Registry::query()->whereIn('id', array_column($leads, 'registry_id'))->get()->keyBy('id');

        // Step 3: each anagrafica still mirroring its lead takes the new operator's Referent.
        foreach ($leads as $lead) {
            $newReferentId = $referentByUser[$lead['operator_id']] ?? null;
            $registry = $registries->get($lead['registry_id']);

            if ($newReferentId === null || $registry === null) {
                continue;
            }

            $previousOperatorId = $previousOperatorByLead[$lead['id']];
            $previousReferentId = $previousOperatorId === null ? null : ($referentByUser[$previousOperatorId] ?? null);
            $currentReferentId = $registry->commercial_id === null ? null : (int) $registry->commercial_id;

            if ($currentReferentId === null || ($currentReferentId === $previousReferentId && $currentReferentId !== $newReferentId)) {
                $registry->update(['commercial_id' => $newReferentId]);
            }
        }
    }

    /**
     * @param  array<int, int|null>  $previousOperatorByLead
     * @return array<int, array{id: int, registry_id: int, operator_id: int}>
     */
    private function movedLeads(array $previousOperatorByLead): array
    {
        return Lead::query()
            ->whereIn('id', array_keys($previousOperatorByLead))
            ->whereNotNull('operator_id')
            ->orderBy('id')
            ->get(['id', 'registry_id', 'operator_id'])
            ->map(static fn (Lead $lead): array => [
                'id' => (int) $lead->id,
                'registry_id' => (int) $lead->registry_id,
                'operator_id' => (int) $lead->operator_id,
            ])
            ->filter(static fn (array $lead): bool => $lead['operator_id'] !== $previousOperatorByLead[$lead['id']])
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, int> user id => linked Referent id
     */
    private function referentsOf(array $userIds): array
    {
        return Referent::query()
            ->whereIn('user_id', array_unique($userIds))
            ->pluck('id', 'user_id')
            ->map(intval(...))
            ->all();
    }
}
