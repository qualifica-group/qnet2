<?php

declare(strict_types=1);

namespace App\Services\WorkOrders;

use App\Http\Resources\WorkOrderTimeEntryResource;
use App\Models\TimeEntry;
use App\Models\WorkOrder;
use App\Services\TimeEntries\TimeEntryCostCalculator;
use Illuminate\Support\Collection;

/**
 * Builds the read-only segnatempo payload of a commessa (spec 0467): every
 * voce with `work_order_id` on it, whoever logged it, the figures per person
 * and the commessa totals. The cost (spec 0460, TimeEntryCostCalculator) is
 * computed only when the caller asks for it, never computed and then hidden.
 */
final class WorkOrderTimeEntryOverviewBuilder
{
    public function __construct(private readonly TimeEntryCostCalculator $calculator) {}

    /**
     * @return array{can_view_cost: bool, totals: array<string, int>, people: list<array<string, mixed>>, entries: list<array<string, mixed>>}
     */
    public function build(WorkOrder $workOrder, bool $withCost): array
    {
        // Step 1: the voci of the commessa with the relations the shape reads.
        $entries = TimeEntry::query()
            ->where('work_order_id', $workOrder->id)
            ->with(['user', 'taskType', 'taskCategory', 'task', 'workOrderStage'])
            ->orderByDesc('date')->orderByDesc('start_time')->orderByDesc('id')
            ->get();

        // Step 2: the cost of each voce, only for an actor allowed to see it.
        $costs = $withCost ? $this->calculator->forEntries($entries) : null;

        // Step 3: totals, per-person figures and the rows.
        $people = $this->people($entries, $costs);

        return [
            'can_view_cost' => $withCost,
            'totals' => ['people_count' => count($people)] + $this->figures($entries, $costs),
            'people' => $people,
            'entries' => $entries
                ->map(fn (TimeEntry $entry): array => $this->row($entry, $costs))
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  Collection<int, TimeEntry>  $entries
     * @param  array<int, int|null>|null  $costs
     * @return list<array<string, mixed>> most minutes first, then by name
     */
    private function people(Collection $entries, ?array $costs): array
    {
        return $entries
            ->groupBy('user_id')
            ->map(fn (Collection $group): array => [
                'user' => ['id' => $group->first()->user->id, 'name' => $group->first()->user->name],
                ...$this->figures($group, $costs),
            ])
            ->sort(fn (array $a, array $b): int => [$b['minutes'], $a['user']['name']] <=> [$a['minutes'], $b['user']['name']])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, TimeEntry>  $entries
     * @param  array<int, int|null>|null  $costs
     * @return array<string, int>
     */
    private function figures(Collection $entries, ?array $costs): array
    {
        $figures = ['minutes' => (int) $entries->sum('minutes'), 'entries_count' => $entries->count()];
        if ($costs === null) {
            return $figures;
        }

        $summary = TimeEntryCostCalculator::summarize($entries, $costs);

        return $figures + ['cost_cents' => $summary['total_cents'], 'unpriced_minutes' => $summary['unpriced_minutes']];
    }

    /**
     * @param  array<int, int|null>|null  $costs
     * @return array<string, mixed>
     */
    private function row(TimeEntry $entry, ?array $costs): array
    {
        $resource = new WorkOrderTimeEntryResource($entry);
        if ($costs !== null) {
            $resource->withCost($costs[$entry->id] ?? null);
        }

        return $resource->resolve();
    }
}
