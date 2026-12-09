<?php

declare(strict_types=1);

namespace App\Services\RequestManagement;

use App\Models\Opportunity;
use App\Models\Registry;
use App\Services\Registries\PrimaryReferentElector;
use Illuminate\Validation\ValidationException;

/**
 * The "Referenti" group of the work panel's client section (user request
 * 2026-11-30): the referents linked to the request's client, the same
 * `referent_registry` links the Registries form edits. A submitted list is
 * authoritative, like the form's `referent_ids`; the principale and the
 * secondario follow through PrimaryReferentElector, as they do there.
 *
 * Runs before RequestClientProfileWriter: a phone the client's own referents
 * hold is free for its card (IdentityUniquenessScope::phoneSharingOwners), so
 * a referent linked in this same save already counts when the phone is checked.
 */
final class RequestClientReferentWriter
{
    public const string KEY = 'client_referent_ids';

    public function __construct(private readonly PrimaryReferentElector $elector) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $changed
     * @param  array<string, mixed>  $old
     *
     * @throws ValidationException when the request has no client to link to
     */
    public function apply(Opportunity $opportunity, array $data, array &$changed, array &$old): void
    {
        if (! array_key_exists(self::KEY, $data)) {
            return;
        }

        $registry = $opportunity->registry;

        if (! $registry instanceof Registry) {
            throw ValidationException::withMessages([self::KEY => 'The request has no client to write to.']);
        }

        // Step 1: replace the links, keeping the submitted order for the roles
        $submitted = array_values(array_unique(array_map('intval', (array) $data[self::KEY])));
        $previous = $this->linkedIds($registry);
        $attached = array_map('intval', $registry->referents()->sync($submitted)['attached']);

        // Step 2: keep principale and secondario among the linked referents
        $this->elector->elect($registry, $registry->primary_referent_id, array_values(array_intersect($submitted, $attached)));

        // Step 3: report the change for the request's activity entry
        $current = $submitted;
        sort($current);

        if ($previous !== $current) {
            $old[self::KEY] = $previous;
            $changed[self::KEY] = $current;
        }

        $opportunity->unsetRelation('registry');
    }

    /**
     * @return array<int, int> sorted, so two link sets compare regardless of order
     */
    private function linkedIds(Registry $registry): array
    {
        $ids = $registry->referents()->pluck('referents.id')->map(static fn ($id): int => (int) $id)->all();
        sort($ids);

        return $ids;
    }
}
