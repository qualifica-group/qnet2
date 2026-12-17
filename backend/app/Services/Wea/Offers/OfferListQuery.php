<?php

declare(strict_types=1);

namespace App\Services\Wea\Offers;

use App\Models\CompanySite;
use App\Models\OperationalSite;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\Registry;
use App\Models\User;
use App\Services\Wea\Offers\Concerns\ResolvesLegacyIds;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/**
 * The offers of a page, filtered like the legacy `OfferController::index` and ordered
 * by offer date, newest first (spec 0464, D-7). A legacy id in a filter is resolved
 * through `old_id`; one that matches nothing gives an empty page.
 */
final class OfferListQuery
{
    use ResolvesLegacyIds;

    public function __construct(private readonly LegacyOfferStatus $status) {}

    /**
     * @param  array<string, mixed>  $filters  validated OfferIndexRequest input
     * @return LengthAwarePaginator<int, Quote>
     */
    public function paginate(array $filters, int $page, int $limit): LengthAwarePaginator
    {
        $query = Quote::query()
            ->orderByDesc('quotes.quote_date')
            ->orderByDesc('quotes.id');

        $this->applyIdentityFilters($query, $filters);
        $this->applyStatusAndDates($query, $filters);

        return $query->paginate($limit, ['quotes.*'], 'page', $page);
    }

    /**
     * @param  Builder<Quote>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyIdentityFilters(Builder $query, array $filters): void
    {
        if (isset($filters['customer_id'])) {
            $opportunityIds = Opportunity::query()
                ->whereIn('registry_id', $this->idsByOldId(Registry::class, $filters['customer_id']))
                ->select('id');
            $query->whereIn('quotes.opportunity_id', $opportunityIds);
        }

        if (isset($filters['opportunity_id'])) {
            $query->whereIn('quotes.opportunity_id', $this->idsByOldId(Opportunity::class, $filters['opportunity_id']));
        }

        if (isset($filters['assigned_to'])) {
            $userIds = $this->idsByOldId(User::class, $filters['assigned_to']);
            $query->whereHas('managers', static fn (Builder $managers) => $managers
                ->whereIn('users.id', $userIds)
                ->where('quote_user.position', OfferPageLoader::ASSIGNED_POSITION));
        }

        if (isset($filters['business_unit'])) {
            $query->whereIn('quotes.company_site_id', $this->idsByOldId(CompanySite::class, $filters['business_unit']));
        }

        if (isset($filters['sede_id'])) {
            $query->whereIn('quotes.operational_site_id', $this->idsByOldId(OperationalSite::class, $filters['sede_id']));
        }
    }

    /**
     * @param  Builder<Quote>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyStatusAndDates(Builder $query, array $filters): void
    {
        if (isset($filters['status_quotation'])) {
            $this->status->applyFilter($query, (int) $filters['status_quotation']);
        }

        if (! empty($filters['date_from'])) {
            $query->where('quotes.quote_date', '>=', Carbon::parse($filters['date_from'])->toDateString());
        }

        if (! empty($filters['date_to'])) {
            $query->where('quotes.quote_date', '<=', Carbon::parse($filters['date_to'])->toDateString());
        }

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(static fn (Builder $search) => $search
                ->where('quotes.title', 'like', $term)
                ->orWhere('quotes.code', 'like', $term)
                ->orWhere('quotes.internal_notes', 'like', $term)
                ->orWhere('quotes.old_id', 'like', $term));
        }
    }
}
