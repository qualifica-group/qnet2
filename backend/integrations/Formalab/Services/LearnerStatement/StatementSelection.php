<?php

declare(strict_types=1);

namespace Integrations\Formalab\Services\LearnerStatement;

use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * The commesse selected in the Commesse grid for the bulk prospetto export
 * (spec 0460 D-4/D-5): only those whose costs the user may see, and which of
 * them have a prospetto (training category with the class chosen).
 */
final class StatementSelection
{
    public function __construct(private readonly LearnerStatementLoader $loader) {}

    /**
     * The selected work orders the user may see the costs of, in code order; the others are dropped silently.
     *
     * @param  list<int>  $ids
     * @return Collection<int, WorkOrder>
     */
    public function visible(array $ids, User $user): Collection
    {
        return WorkOrder::query()->whereIn('id', $ids)->orderBy('code')->get()
            ->filter(static fn (WorkOrder $workOrder): bool => Gate::forUser($user)->allows('viewCosts', $workOrder))
            ->values();
    }

    public function hasStatement(WorkOrder $workOrder): bool
    {
        return $this->loader->isEligible($workOrder) && $this->loader->chosenEditionId($workOrder) !== null;
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    public function eligibleIds(array $ids, User $user): array
    {
        return $this->visible($ids, $user)
            ->filter(fn (WorkOrder $workOrder): bool => $this->hasStatement($workOrder))
            ->map(static fn (WorkOrder $workOrder): int => $workOrder->id)
            ->values()
            ->all();
    }
}
