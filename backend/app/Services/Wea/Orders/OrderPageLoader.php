<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Models\Company;
use App\Models\CompanySite;
use App\Models\OperationalSite;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderWorkflowStatus;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Loads, for the commesse of one page, every record the legacy order row embeds: one query per
 * source, never one per commessa (spec 0464, D-9). The money sources are loaded by
 * OrderMoneyLoader.
 */
final class OrderPageLoader
{
    public function __construct(
        private readonly OrderMoneyLoader $money,
        private readonly OrderBusinessFunctions $functions,
    ) {}

    /**
     * @param  Collection<int, WorkOrder>  $orders
     * @return array{0: OrderPageData, 1: OrderMoneyData}
     */
    public function load(Collection $orders): array
    {
        // Step 1: the lines of the page and, from them, each commessa's reference offer
        $orderIds = $orders->modelKeys();
        $lines = $this->money->lines($orderIds);
        $referenceQuoteIds = $this->referenceQuoteIds($orders, $lines);

        // Step 2: the offers and everything they point to
        $quotes = Quote::query()
            ->whereIn('id', $this->ids($referenceQuoteIds))
            ->get(['id', 'old_id', 'title', 'opportunity_id', 'commercial_id', 'reporter_id', 'company_id', 'company_site_id', 'operational_site_id'])
            ->keyBy('id');
        $opportunities = Opportunity::query()->whereIn('id', $this->ids($quotes->pluck('opportunity_id')->all()))->get(['id', 'old_id', 'registry_id'])->keyBy('id');
        [$supervisors, $participants] = [$this->people('work_order_supervisor', $orderIds, 'id'), $this->people('work_order_participant', $orderIds, 'position')];

        $data = new OrderPageData(
            referenceQuoteIds: $referenceQuoteIds,
            quotes: $quotes,
            opportunities: $opportunities,
            registries: $this->registries([...$opportunities->pluck('registry_id')->all(), ...$orders->pluck('registry_id')->all()]),
            referents: $this->referents([...$quotes->pluck('commercial_id')->all(), ...$quotes->pluck('reporter_id')->all()]),
            users: $this->users(Arr::flatten([$supervisors, $participants])),
            companies: Company::query()->whereIn('id', $this->ids([...$quotes->pluck('company_id')->all(), ...$orders->pluck('company_id')->all()]))->get(['id', 'old_id', 'denomination'])->keyBy('id'),
            companySites: CompanySite::query()->whereIn('id', $this->ids([...$quotes->pluck('company_site_id')->all(), ...$orders->pluck('company_site_id')->all()]))->get(['id', 'old_id', 'name'])->keyBy('id'),
            operationalSites: OperationalSite::query()
                ->whereIn('id', $this->ids([...$quotes->pluck('operational_site_id')->all(), ...$orders->pluck('operational_site_id')->all()]))
                ->with('addresses.state')
                ->get(['id', 'old_id', 'alias'])
                ->keyBy('id'),
            supervisorIds: $supervisors,
            participantIds: $participants,
            functionNames: $this->functions->forOrders($orders, $opportunities, $quotes, $referenceQuoteIds),
            workflowStatusNames: $this->workflowStatusNames($orders),
        );

        return [$data, $this->money->load($orderIds, $lines)];
    }

    /**
     * The offer of the commessa, or the lowest offer id among its assigned lines
     * (WorkOrderReferenceQuote), null for a commessa born without an offer.
     *
     * @param  Collection<int, WorkOrder>  $orders
     * @param  array<int, list<QuoteLine>>  $lines
     * @return array<int, int|null>
     */
    private function referenceQuoteIds(Collection $orders, array $lines): array
    {
        $ids = [];

        foreach ($orders as $order) {
            $lineQuoteIds = array_map(static fn ($line): int => $line->quote_id, $lines[$order->id] ?? []);
            $ids[$order->id] = $order->quote_id ?? ($lineQuoteIds === [] ? null : min($lineQuoteIds));
        }

        return $ids;
    }

    /**
     * The user ids of a team pivot, in the order the legacy picked "the first".
     *
     * @param  list<int>  $orderIds
     * @return array<int, list<int>>
     */
    private function people(string $pivot, array $orderIds, string $order): array
    {
        $people = [];
        $query = DB::table($pivot)->whereIn('work_order_id', $orderIds)->orderBy($order);
        $rows = ($order === 'id' ? $query : $query->orderBy('id'))->get(['work_order_id', 'user_id']);

        foreach ($rows as $row) {
            $people[(int) $row->work_order_id][] = (int) $row->user_id;
        }

        return $people;
    }

    /**
     * @param  array<int, int|null>  $ids
     * @return Collection<int, Registry>
     */
    private function registries(array $ids): Collection
    {
        return Registry::query()
            ->whereIn('id', $this->ids($ids))
            ->with(['personalData.addresses.city'])
            ->get()
            ->keyBy('id');
    }

    /**
     * @param  array<int, int|null>  $ids
     * @return Collection<int, Referent>
     */
    private function referents(array $ids): Collection
    {
        return Referent::query()->whereIn('id', $this->ids($ids))->with('personalData')->get()->keyBy('id');
    }

    /**
     * @param  array<int, int|null>  $ids
     * @return Collection<int, User>
     */
    private function users(array $ids): Collection
    {
        return User::query()->whereIn('id', $this->ids($ids))->with('personalData')->get()->keyBy('id');
    }

    /**
     * The names of the workflow statuses of the commesse born in qnet-2: they have no legacy
     * consultancy status, so their own "Stato lavorazione" stands in for it.
     *
     * @param  Collection<int, WorkOrder>  $orders
     * @return array<int, string>
     */
    private function workflowStatusNames(Collection $orders): array
    {
        $ids = $orders->whereNull('old_id')->pluck('work_order_workflow_status_id')->all();

        return WorkOrderWorkflowStatus::query()->whereIn('id', $this->ids($ids))->pluck('name', 'id')->all();
    }

    /**
     * @param  array<int, int|null>  $ids
     * @return list<int>
     */
    private function ids(array $ids): array
    {
        return array_values(array_unique(array_map('intval', array_filter($ids, static fn (?int $id): bool => $id !== null))));
    }
}
