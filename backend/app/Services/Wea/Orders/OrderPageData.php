<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Models\Company;
use App\Models\CompanySite;
use App\Models\OperationalSite;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Collection;

/**
 * Every record the legacy order row embeds, loaded once for the whole page (spec 0464, D-9),
 * with the lookups that tell which one belongs to which commessa: the reference offer's
 * records, or the commessa's own when it was born without an offer (spec 0431).
 */
final class OrderPageData
{
    /**
     * @param  array<int, int|null>  $referenceQuoteIds  work order id => reference offer id
     * @param  Collection<int, Quote>  $quotes
     * @param  Collection<int, Opportunity>  $opportunities
     * @param  Collection<int, Registry>  $registries
     * @param  Collection<int, Referent>  $referents
     * @param  Collection<int, User>  $users
     * @param  Collection<int, Company>  $companies
     * @param  Collection<int, CompanySite>  $companySites
     * @param  Collection<int, OperationalSite>  $operationalSites
     * @param  array<int, list<int>>  $supervisorIds  work order id => user ids, first assigned first
     * @param  array<int, list<int>>  $participantIds
     * @param  array<int, string|null>  $functionNames  work order id => ", "-joined business functions
     * @param  array<int, string>  $workflowStatusNames  workflow status id => name
     */
    public function __construct(
        public readonly array $referenceQuoteIds,
        public readonly Collection $quotes,
        public readonly Collection $opportunities,
        public readonly Collection $registries,
        public readonly Collection $referents,
        public readonly Collection $users,
        public readonly Collection $companies,
        public readonly Collection $companySites,
        public readonly Collection $operationalSites,
        public readonly array $supervisorIds,
        public readonly array $participantIds,
        public readonly array $functionNames,
        public readonly array $workflowStatusNames,
    ) {}

    public function quote(WorkOrder $workOrder): ?Quote
    {
        $quoteId = $this->referenceQuoteIds[$workOrder->id] ?? null;

        return $quoteId === null ? null : $this->quotes->get($quoteId);
    }

    public function registry(WorkOrder $workOrder): ?Registry
    {
        $registryId = $workOrder->is_standalone
            ? $workOrder->registry_id
            : $this->opportunities->get($this->quote($workOrder)?->opportunity_id)?->registry_id;

        return $registryId === null ? null : $this->registries->get($registryId);
    }

    public function company(WorkOrder $workOrder): ?Company
    {
        return $this->companies->get($workOrder->company_id ?? $this->quote($workOrder)?->company_id);
    }

    public function companySite(WorkOrder $workOrder): ?CompanySite
    {
        return $this->companySites->get($workOrder->company_site_id ?? $this->quote($workOrder)?->company_site_id);
    }

    public function operationalSite(WorkOrder $workOrder): ?OperationalSite
    {
        return $this->operationalSites->get($workOrder->operational_site_id ?? $this->quote($workOrder)?->operational_site_id);
    }
}
