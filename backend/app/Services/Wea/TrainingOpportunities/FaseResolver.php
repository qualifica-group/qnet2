<?php

declare(strict_types=1);

namespace App\Services\Wea\TrainingOpportunities;

/**
 * The legacy phase ("fase") of an opportunity, rebuilt from the workflow-status groups of its
 * offers: the legacy stored it on the opportunity, qnet-2 computes the status from the offers.
 */
final class FaseResolver
{
    /**
     * @param  list<string>  $groups  groups of the opportunity's offers, empty without offers
     * @return array{id: int, title: string, status: ?string, position: int}
     */
    public static function resolve(array $groups): array
    {
        foreach (TrainingOpportunityCatalogue::GROUP_FASE as $group => $faseId) {
            if (in_array($group, $groups, true)) {
                return TrainingOpportunityCatalogue::FASES[$faseId];
            }
        }

        return TrainingOpportunityCatalogue::FASES[TrainingOpportunityCatalogue::FASE_NEW];
    }

    /**
     * Offer groups that resolve to a legacy phase (for the `status` filter).
     *
     * @return list<string>
     */
    public static function groupsOf(int $faseId): array
    {
        return array_keys(array_filter(
            TrainingOpportunityCatalogue::GROUP_FASE,
            static fn (int $id): bool => $id === $faseId,
        ));
    }

    /**
     * Groups that win over `$group` in resolve(): an opportunity shows the phase of `$group` only
     * when none of its offers sits in one of these.
     *
     * @return list<string>
     */
    public static function groupsAbove(string $group): array
    {
        $order = array_keys(TrainingOpportunityCatalogue::GROUP_FASE);

        return array_slice($order, 0, (int) array_search($group, $order, true));
    }

    /**
     * Phases carrying a legacy `fases.status` value (`pending` / `closed`).
     *
     * @return list<int>
     */
    public static function fasesWithStatus(string $status): array
    {
        return array_keys(array_filter(
            TrainingOpportunityCatalogue::FASES,
            static fn (array $fase): bool => $fase['status'] === $status,
        ));
    }
}
