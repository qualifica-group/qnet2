<?php

declare(strict_types=1);

namespace App\Services\Wea\Offers;

use App\Enums\QuoteLineType;
use App\Models\CompanySite;
use App\Models\Contract;
use App\Models\OperationalSite;
use App\Models\Opportunity;
use App\Models\PaymentMethod;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\QuoteWorkflowStatus;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\User;
use App\Models\VatRate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Loads, for the offers of one page, every record the legacy response embeds: one query
 * per source, never one per offer (spec 0464, D-9).
 */
final class OfferPageLoader
{
    /** Morph aliases of the commission recipients. */
    private const string RECIPIENT_REFERENT = 'referent';

    private const string RECIPIENT_USER = 'user';

    private const string RECIPIENT_REGISTRY = 'registry';

    /** Manager positions that become the legacy `assigned_to` and `assigned2_to`. */
    public const int ASSIGNED_POSITION = 1;

    public const int ASSIGNED2_POSITION = 2;

    public function __construct(private readonly LegacyOfferStatus $status) {}

    /**
     * @param  Collection<int, Quote>  $quotes
     */
    public function load(Collection $quotes): OfferPageData
    {
        // Step 1: the offers' own children.
        $quoteIds = $quotes->modelKeys();
        $opportunities = $this->opportunities($quotes);
        $lines = $this->lines($quoteIds);
        $managers = $this->managers($quoteIds);
        $recipients = $this->recipients($lines);

        // Step 2: the people and companies they point to.
        $registries = $this->registries([...$opportunities->pluck('registry_id')->all(), ...$recipients[self::RECIPIENT_REGISTRY]]);
        $referents = $this->referents([...$quotes->pluck('commercial_id')->all(), ...$quotes->pluck('reporter_id')->all(), ...$opportunities->pluck('referent_id')->all(), ...$recipients[self::RECIPIENT_REFERENT]]);
        $users = $this->users([...$quotes->pluck('supervisor_id')->all(), ...Arr::flatten($managers), ...$recipients[self::RECIPIENT_USER]]);

        // Step 3: status, contract and the opportunity phase derived from its offers.
        [$statuses, $phases] = $this->statusesAndPhases($quotes, $opportunities);

        // Step 4: legacy ids of the lookups and of the lines' categories.
        $categoryIds = $lines->flatten(1)->map(static fn (QuoteLine $line): ?int => $line->product?->category_id)->filter()->unique()->values()->all();

        return new OfferPageData(
            opportunities: $opportunities,
            registries: $registries,
            referents: $referents,
            users: $users,
            linesByQuote: $lines,
            contracts: Contract::query()->whereIn('quote_id', $quoteIds)->with('contractStatus')->get()->keyBy('quote_id'),
            statuses: $statuses,
            managers: $managers,
            companySiteOldIds: $this->oldIds(CompanySite::class, $quotes->pluck('company_site_id')->all()),
            operationalSiteOldIds: $this->oldIds(OperationalSite::class, $quotes->pluck('operational_site_id')->all()),
            paymentMethodOldIds: $this->oldIds(PaymentMethod::class, $quotes->pluck('payment_method_id')->all()),
            vatRateOldIds: $this->oldIds(VatRate::class, $lines->flatten(1)->pluck('vat_rate_id')->all()),
            categoryOldIds: $this->oldIds(ProductCategory::class, $categoryIds),
            opportunityPhases: $phases,
        );
    }

    /**
     * @param  Collection<int, Quote>  $quotes
     * @return Collection<int, Opportunity>
     */
    private function opportunities(Collection $quotes): Collection
    {
        return Opportunity::query()
            ->whereIn('id', $quotes->pluck('opportunity_id')->unique()->all())
            ->get(['id', 'old_id', 'name', 'registry_id', 'referent_id'])
            ->keyBy('id');
    }

    /**
     * @param  array<int, int>  $quoteIds
     * @return Collection<int, Collection<int, QuoteLine>>
     */
    private function lines(array $quoteIds): Collection
    {
        return QuoteLine::query()
            ->whereIn('quote_id', $quoteIds)
            ->where('line_type', QuoteLineType::Revenue)
            ->with(['product:id,old_id,old_source,name,code,category_id,product_typology_id', 'product.productTypology:id,name', 'commissions'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('quote_id');
    }

    /**
     * @param  array<int, int>  $quoteIds
     * @return array<int, array<int, int>>
     */
    private function managers(array $quoteIds): array
    {
        $managers = [];

        $rows = DB::table('quote_user')
            ->whereIn('quote_id', $quoteIds)
            ->whereIn('position', [self::ASSIGNED_POSITION, self::ASSIGNED2_POSITION])
            ->get(['quote_id', 'user_id', 'position']);

        foreach ($rows as $row) {
            $managers[(int) $row->quote_id][(int) $row->position] = (int) $row->user_id;
        }

        return $managers;
    }

    /**
     * The recipient ids of the lines' commissions, by morph alias.
     *
     * @param  Collection<int, Collection<int, QuoteLine>>  $lines
     * @return array<string, list<int>>
     */
    private function recipients(Collection $lines): array
    {
        $recipients = [self::RECIPIENT_REFERENT => [], self::RECIPIENT_USER => [], self::RECIPIENT_REGISTRY => []];

        foreach ($lines->flatten(1) as $line) {
            foreach ($line->commissions as $commission) {
                if (isset($recipients[$commission->recipient_type])) {
                    $recipients[$commission->recipient_type][] = (int) $commission->recipient_id;
                }
            }
        }

        return $recipients;
    }

    /**
     * @param  array<int, int|null>  $ids
     * @return Collection<int, Registry>
     */
    private function registries(array $ids): Collection
    {
        return Registry::query()
            ->whereIn('id', $this->ids($ids))
            ->with(['personalData.contacts', 'personalData.addresses.city'])
            ->get()
            ->keyBy('id');
    }

    /**
     * @param  array<int, int|null>  $ids
     * @return Collection<int, Referent>
     */
    private function referents(array $ids): Collection
    {
        return Referent::query()
            ->whereIn('id', $this->ids($ids))
            ->with(['personalData.contacts'])
            ->get()
            ->keyBy('id');
    }

    /**
     * @param  array<int, int|null>  $ids
     * @return Collection<int, User>
     */
    private function users(array $ids): Collection
    {
        return User::query()
            ->whereIn('id', $this->ids($ids))
            ->with('personalData')
            ->get()
            ->keyBy('id');
    }

    /**
     * The workflow statuses of the page's offers and of every other offer of their
     * opportunities (one query), and the legacy phase of each opportunity.
     *
     * @param  Collection<int, Quote>  $quotes
     * @param  Collection<int, Opportunity>  $opportunities
     * @return array{0: Collection<int, QuoteWorkflowStatus>, 1: array<int, int>}
     */
    private function statusesAndPhases(Collection $quotes, Collection $opportunities): array
    {
        $siblings = Quote::query()
            ->whereIn('opportunity_id', $opportunities->modelKeys())
            ->get(['id', 'opportunity_id', 'quote_workflow_status_id']);

        $statuses = QuoteWorkflowStatus::query()
            ->whereIn('id', $siblings->pluck('quote_workflow_status_id')->merge($quotes->pluck('quote_workflow_status_id'))->unique()->all())
            ->get()
            ->keyBy('id');

        $withProforma = DB::table('proforma_requests')->whereIn('quote_id', $siblings->modelKeys())->distinct()->pluck('quote_id')->flip();

        $phases = $siblings->groupBy('opportunity_id')->map(fn (Collection $offers): int => $this->status->opportunityPhase(
            $offers->map(static fn (Quote $offer): ?QuoteWorkflowStatus => $statuses->get($offer->quote_workflow_status_id))->filter(),
            $offers->contains(static fn (Quote $offer): bool => $withProforma->has($offer->id)),
        ))->all();

        return [$statuses, $phases];
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<int, int|null>  $ids
     * @return array<int, int|null>
     */
    private function oldIds(string $model, array $ids): array
    {
        return $model::query()
            ->whereIn('id', $this->ids($ids))
            ->pluck('old_id', 'id')
            ->map(static fn (mixed $oldId): ?int => $oldId === null ? null : (int) $oldId)
            ->all();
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
