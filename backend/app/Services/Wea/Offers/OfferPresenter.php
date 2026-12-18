<?php

declare(strict_types=1);

namespace App\Services\Wea\Offers;

use App\Models\Quote;
use App\Models\QuoteLine;
use App\Services\Wea\Support\LegacyFormat;
use Illuminate\Support\Collection;

/**
 * One offer in the shape of the legacy `Quotation::toArray()` of `GET /api/v2/offers`
 * (spec 0464, D-3): same keys in the same order, legacy ids (D-2), then the qnet-2 keys.
 * Columns without a qnet-2 equivalent keep their empty legacy value: `number`, `advance_payment`,
 * the quote-level commission percentages/costs and supplier/technical groups, `gruppi_di_lavoro`
 * (the offer's work groups were not migrated), `site_id`/`technical_*` of the lines.
 */
final class OfferPresenter
{
    private const array COST_KEYS = ['agent_cost', 'signaler_cost', 'supervisor_cost', 'supplier_cost', 'technical_cost'];

    public function __construct(
        private readonly OfferPartyPresenter $parties,
        private readonly OfferLinePresenter $linePresenter,
        private readonly LegacyOfferStatus $status,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function present(Quote $quote, OfferPageData $page): array
    {
        $opportunity = $page->opportunities->get($quote->opportunity_id);
        $registry = $opportunity === null ? null : $page->registries->get($opportunity->registry_id);
        $contact = $opportunity === null ? null : $page->referents->get($opportunity->referent_id);
        $commercial = $page->referents->get($quote->commercial_id);
        $reporter = $page->referents->get($quote->reporter_id);
        $supervisor = $page->users->get($quote->supervisor_id);
        $contract = $page->contracts->get($quote->id);
        $lines = $page->linesByQuote->get($quote->id, new Collection);
        $lineItems = $lines->map(fn (QuoteLine $line): array => $this->linePresenter->present($line, $quote, $page))->values()->all();
        $code = $this->status->code($page->statuses->get($quote->quote_workflow_status_id), $contract);
        $isWon = ! in_array($code, [LegacyOfferStatus::PRESENTED, LegacyOfferStatus::ACCEPTED_BY_CLIENT, LegacyOfferStatus::DECLINED], true);
        $total = (float) $quote->revenue_net === 0.0 ? null : OfferDecimal::format($quote->revenue_net, OfferDecimal::AMOUNT_SCALE);
        $acceptedAt = $contract?->accepted_at ?? ($isWon ? $quote->accepted_at : null);

        return [
            'id' => $this->parties->oldId($quote),
            'number' => '',
            'opportunity_id' => $this->parties->oldId($opportunity),
            'customer_id' => $this->parties->oldId($registry),
            'contact_id' => $this->parties->oldId($contact),
            'title' => $quote->title,
            'datequotation' => LegacyFormat::date($quote->quote_date, LegacyFormat::DATE_DMY),
            'description' => $quote->internal_notes,
            'agent_id' => $this->parties->oldId($commercial),
            'agent_perc' => null,
            'agent_cost' => null,
            'signaler_id' => $this->parties->oldId($reporter),
            'signaler_perc' => null,
            'signaler_cost' => null,
            'supervisor_id' => $this->parties->oldId($supervisor),
            'supervisor_perc' => null,
            'supervisor_cost' => null,
            'supplier_id' => null,
            'supplier_perc' => null,
            'supplier_cost' => null,
            'technical_id' => null,
            'technical_perc' => null,
            'technical_cost' => null,
            'total' => $total,
            'totalcost' => $total === null ? null : OfferDecimal::format((float) $quote->cost_net + $this->commissionCost($lineItems), OfferDecimal::AMOUNT_SCALE),
            'advance_payment' => null,
            'assigned_to' => $this->parties->oldId($page->users->get($page->managers[$quote->id][OfferPageLoader::ASSIGNED_POSITION] ?? null)),
            'assigned2_to' => $this->parties->oldId($page->users->get($page->managers[$quote->id][OfferPageLoader::ASSIGNED2_POSITION] ?? null)),
            'status_quotation' => $code,
            'accepted_validated_data' => LegacyFormat::date($isWon ? $acceptedAt : null, LegacyFormat::DATE_DMY),
            'accepted_data' => LegacyFormat::date($acceptedAt, LegacyFormat::DATE_DMY),
            'declined_data' => LegacyFormat::date($code === LegacyOfferStatus::TERMINATED ? $contract?->terminated_at : null, LegacyFormat::DATE_DMY),
            'validated_data' => LegacyFormat::date($contract?->validated_at, LegacyFormat::DATE_DMY),
            'renewal_date' => LegacyFormat::date($contract?->renewal_date, LegacyFormat::DATE_DMY),
            'business_unit' => $page->companySiteOldIds[$quote->company_site_id] ?? null,
            'payment_id' => $page->paymentMethodOldIds[$quote->payment_method_id] ?? null,
            'sede_id' => $page->operationalSiteOldIds[$quote->operational_site_id] ?? null,
            'created_at' => LegacyFormat::timestamp($quote->created_at),
            'updated_at' => LegacyFormat::timestamp($quote->updated_at),
            'quotationservices' => $lineItems,
            'opportunity' => $opportunity === null ? null : [
                'id' => $this->parties->oldId($opportunity),
                'title' => LegacyFormat::name($opportunity->name),
                'status' => $page->opportunityPhases[$opportunity->id] ?? null,
            ],
            'customer' => $this->parties->customer($registry),
            'contact' => $this->parties->contact($contact),
            'commerciale' => $this->parties->person($commercial),
            'segnalatore' => $this->parties->person($reporter),
            'gruppi_di_lavoro' => [],
            'qnet2_id' => $quote->id,
            'origine' => LegacyFormat::origin($this->parties->oldId($quote)),
            'customer_qnet2_id' => $registry?->id,
        ];
    }

    /**
     * The legacy `totalcost` adds the commission amounts of the offer's lines to its cost lines.
     *
     * @param  list<array<string, mixed>>  $lineItems
     */
    private function commissionCost(array $lineItems): float
    {
        $cost = 0.0;

        foreach ($lineItems as $item) {
            foreach (self::COST_KEYS as $key) {
                $cost += (float) $item[$key];
            }
        }

        return $cost;
    }
}
