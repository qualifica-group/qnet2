<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Models\Address;
use App\Models\PersonalData;
use App\Models\Referent;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Wea\Support\LegacyFormat;
use App\Support\Geo\GeoNameLocalizer;

/**
 * The 50 keys every legacy `GET /api/v2/orders` row carries, in the legacy order (OrderController
 * `buildSelectColumns`, spec 0464), with the qnet-2 data of the commessa; and the keys WeA adds
 * after them (D-2). A key qnet-2 has no data for stays present with the value the legacy gives
 * an empty column.
 */
final class OrderPresenter
{
    private const string PROFORMA_ISSUED = 'Proforma emessa';

    public function __construct(
        private readonly OrderEconomics $economics,
        private readonly ConsultancyStatusLabels $consultancy,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function common(WorkOrder $order, OrderPageData $data, OrderMoneyData $money): array
    {
        $quote = $data->quote($order);
        $registry = $data->registry($order);
        $address = $this->primaryAddress($registry?->personalData);
        $site = $data->operationalSite($order);
        $siteAddress = $site?->primaryAddress;
        $companySite = $data->companySite($order);
        $description = LegacyEndDateNote::split($order->description);

        return [
            'id' => $order->old_id,
            'title' => $order->title,
            'description' => null,
            'note' => $description['note'],
            'contratto_id' => $quote?->old_id,
            'contratto' => $quote?->title,
            'customer_name' => LegacyFormat::name($registry?->name),
            'customer_id' => $registry?->old_id,
            'contact_name' => null,
            'contact_id' => null,
            'datestart' => LegacyFormat::date($order->start_date, LegacyFormat::DATE_DMY),
            'dateend' => $description['dateend'],
            'site_address' => $address?->line1,
            'city' => GeoNameLocalizer::toItalian($address?->city?->name),
            'status' => LegacyOrderStatus::code($order->work_phase),
            'status_label' => LegacyOrderStatus::label($order->work_phase),
            'stato_consulenza_label' => $this->consultancyLabel($order, $data),
            'date_assigned' => LegacyFormat::date($order->assignment_date, LegacyFormat::DATE_YMD),
            'ultima_nota' => $order->latestNote?->body,
            'data_ultima_nota' => LegacyFormat::date($order->latestNote?->created_at, LegacyFormat::DATE_YMD),
            'agent_name' => $this->referentName($data->referents->get($quote?->commercial_id)),
            'signaler_name' => $this->referentName($data->referents->get($quote?->reporter_id)),
            'euro_status' => isset($money->issuedProforma[$order->id]) ? self::PROFORMA_ISSUED : '',
            'tipo_commessa' => LegacyOrderStatus::type($order->type),
            'responsabile' => $this->userName($data->users->get($data->supervisorIds[$order->id][0] ?? 0)),
            'partecipante' => $this->userName($data->users->get($data->participantIds[$order->id][0] ?? 0)),
            'recall_date' => LegacyFormat::date($order->callback_date, LegacyFormat::DATE_YMD),
            'societa_aziendale' => $data->company($order)?->denomination,
            'business_unit' => LegacyFormat::name($companySite?->name),
            'business_unit_id' => $companySite?->old_id,
            'sede_operativa' => ($siteAddress?->line1 ?? '').' - '.($site?->alias ?? ''),
            'regione' => GeoNameLocalizer::toItalian($siteAddress?->state?->name),
            'funzione_aziendale' => $data->functionNames[$order->id] ?? null,
            'nota_contabile' => null,
            ...$this->economics->figures($order, $money),
        ];
    }

    /**
     * The keys WeA reads to match the commessa with its qnet-2 record (spec 0464, D-2, D-18).
     *
     * @return array<string, mixed>
     */
    public function identity(WorkOrder $order, OrderPageData $data): array
    {
        return [
            'qnet2_id' => $order->id,
            'codice_commessa' => $order->code,
            'origine' => LegacyFormat::origin($order->old_id),
            'customer_qnet2_id' => $data->registry($order)?->id,
            'contratto_qnet2_id' => $data->quote($order)?->id,
            'updated_at' => LegacyFormat::timestamp($order->updated_at),
        ];
    }

    /**
     * The legacy consultancy status; a commessa born in qnet-2 has none of the legacy flow, so
     * its own "Stato lavorazione" stands in.
     */
    private function consultancyLabel(WorkOrder $order, OrderPageData $data): ?string
    {
        $label = $this->consultancy->labelOf($order->attribute_values);

        if ($label !== null || $order->old_id !== null) {
            return $label;
        }

        return $data->workflowStatusNames[$order->work_order_workflow_status_id] ?? null;
    }

    private function primaryAddress(?PersonalData $card): ?Address
    {
        $addresses = $card?->addresses;

        return $addresses?->firstWhere('is_primary', true) ?? $addresses?->first();
    }

    /** CONCAT(last_name, " ", name): null when either part is missing. */
    private function referentName(?Referent $referent): ?string
    {
        $card = $referent?->personalData;

        return $card?->last_name === null || $card->first_name === null
            ? null
            : LegacyFormat::name($card->last_name).' '.LegacyFormat::name($card->first_name);
    }

    /** CONCAT(COALESCE(last_name, ""), " ", COALESCE(name, "")): a single space when nobody is assigned. */
    private function userName(?User $user): string
    {
        $card = $user?->personalData;

        return LegacyFormat::name($card?->last_name).' '.LegacyFormat::name($card?->first_name ?? $user?->name);
    }
}
