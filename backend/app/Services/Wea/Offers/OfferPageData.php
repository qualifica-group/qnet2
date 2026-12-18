<?php

declare(strict_types=1);

namespace App\Services\Wea\Offers;

use App\Models\Contract;
use App\Models\Opportunity;
use App\Models\QuoteLine;
use App\Models\QuoteWorkflowStatus;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Everything the offers of one page reference, loaded with one query per source
 * (spec 0464, D-9) and keyed so the presenters never query.
 *
 * `*OldIds` map a qnet-2 id to its legacy id (null when the record was born in qnet-2).
 */
final readonly class OfferPageData
{
    /**
     * @param  Collection<int, Opportunity>  $opportunities  by id
     * @param  Collection<int, Registry>  $registries  by id
     * @param  Collection<int, Referent>  $referents  by id
     * @param  Collection<int, User>  $users  by id
     * @param  Collection<int, Collection<int, QuoteLine>>  $linesByQuote
     * @param  Collection<int, Contract>  $contracts  by quote id
     * @param  Collection<int, QuoteWorkflowStatus>  $statuses  by id
     * @param  array<int, array<int, int>>  $managers  user id by manager position, by quote id
     * @param  array<int, int|null>  $companySiteOldIds
     * @param  array<int, int|null>  $operationalSiteOldIds
     * @param  array<int, int|null>  $paymentMethodOldIds
     * @param  array<int, int|null>  $vatRateOldIds
     * @param  array<int, int|null>  $categoryOldIds
     * @param  array<int, int>  $opportunityPhases  legacy phase by opportunity id
     */
    public function __construct(
        public Collection $opportunities,
        public Collection $registries,
        public Collection $referents,
        public Collection $users,
        public Collection $linesByQuote,
        public Collection $contracts,
        public Collection $statuses,
        public array $managers,
        public array $companySiteOldIds,
        public array $operationalSiteOldIds,
        public array $paymentMethodOldIds,
        public array $vatRateOldIds,
        public array $categoryOldIds,
        public array $opportunityPhases,
    ) {}
}
