<?php

declare(strict_types=1);

namespace App\Services\Wea\Offers;

use App\Enums\CommissionRecipientRole;
use App\Enums\CommissionType;
use App\Migrations\Sources\ProductsSource;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\QuoteLineCommission;
use App\Services\Wea\Support\LegacyFormat;

/**
 * One offer line in the shape of a legacy `quotationservices` row with its relations
 * (spec 0464, D-3). Commissions fill the agent/signaler/supervisor/supplier groups;
 * `technical` and `site` have no qnet-2 equivalent and stay empty.
 */
final class OfferLinePresenter
{
    /** Legacy `services.folder`: 1 consulting, 2 body; the migration turned it into the product typology. */
    private const int FOLDER_CONSULTING = 1;

    private const int FOLDER_BODY = 2;

    private const string BODY_TYPOLOGY = 'ente';

    /** Legacy group => [role, morph alias of the recipient]. */
    private const array GROUPS = [
        'supplier' => [CommissionRecipientRole::Supplier, 'registry'],
        'supervisor' => [CommissionRecipientRole::Supervisor, 'user'],
        'signaler' => [CommissionRecipientRole::Reporter, 'referent'],
        'agent' => [CommissionRecipientRole::Commercial, 'referent'],
    ];

    public function __construct(private readonly OfferPartyPresenter $parties) {}

    /**
     * @return array<string, mixed>
     */
    public function present(QuoteLine $line, Quote $quote, OfferPageData $page): array
    {
        $groups = [];

        foreach (self::GROUPS as $name => [$role, $recipientType]) {
            $groups[$name] = $this->commissionGroup($line, $role, $recipientType, $page);
        }

        $service = $this->service($line, $page);

        return [
            'id' => $this->parties->oldId($line),
            'quotation_id' => $this->parties->oldId($quote),
            'service_id' => $service['id'] ?? null,
            'description' => $line->additional_description,
            'quantity' => OfferDecimal::format($line->quantity, OfferDecimal::PRICE_SCALE),
            'rate' => $page->vatRateOldIds[$line->vat_rate_id] ?? null,
            'price' => OfferDecimal::format($line->unit_price, OfferDecimal::PRICE_SCALE),
            'site_id' => null,
            ...$this->emptyGroup('technical'),
            ...$this->flatten('supplier', $groups['supplier']),
            ...$this->flatten('supervisor', $groups['supervisor']),
            ...$this->flatten('signaler', $groups['signaler']),
            ...$this->flatten('agent', $groups['agent']),
            'generate_proforma' => null,
            'created_at' => LegacyFormat::timestamp($line->created_at),
            'updated_at' => LegacyFormat::timestamp($line->updated_at),
            'service' => $service,
            'agent' => $groups['agent']['party'],
            'supervisor' => $groups['supervisor']['party'],
            'signaler' => $groups['signaler']['party'],
            'supplier' => $groups['supplier']['party'],
            'technical' => null,
            'site' => null,
        ];
    }

    /**
     * @return array{id: int|null, code: string|null, title: string|null, folder: int, category_service: int|null}|null
     */
    private function service(QuoteLine $line, OfferPageData $page): ?array
    {
        $product = $line->product;

        if ($product === null) {
            return null;
        }

        $migrated = $product->old_source === ProductsSource::OLD_SOURCE;

        return [
            'id' => $migrated ? $this->parties->oldId($product) : null,
            'code' => $product->code,
            'title' => LegacyFormat::name($product->name),
            'folder' => mb_strtolower((string) $product->productTypology?->name) === self::BODY_TYPOLOGY ? self::FOLDER_BODY : self::FOLDER_CONSULTING,
            'category_service' => $page->categoryOldIds[$product->category_id] ?? null,
        ];
    }

    /**
     * @return array{id: int|null, perc: int|null, cost: string|null, party: array<string, mixed>|null}
     */
    private function commissionGroup(QuoteLine $line, CommissionRecipientRole $role, string $recipientType, OfferPageData $page): array
    {
        /** @var QuoteLineCommission|null $commission */
        $commission = $line->commissions->first(static fn (QuoteLineCommission $c): bool => $c->recipient_role === $role && $c->recipient_type === $recipientType);

        if ($commission === null) {
            return ['id' => null, 'perc' => null, 'cost' => null, 'party' => null];
        }

        $recipient = match ($recipientType) {
            'registry' => $this->parties->supplier($page->registries->get($commission->recipient_id)),
            'user' => $this->parties->person($page->users->get($commission->recipient_id)),
            default => $this->parties->person($page->referents->get($commission->recipient_id)),
        };
        $percentage = $commission->commission_type === CommissionType::Percentage;

        return [
            'id' => $recipient['id'] ?? null,
            'perc' => $percentage ? (int) round((float) $commission->value) : 0,
            'cost' => OfferDecimal::format($percentage ? $commission->calculated_amount : $commission->value, OfferDecimal::AMOUNT_SCALE),
            'party' => $recipient,
        ];
    }

    /**
     * @return array<string, null>
     */
    private function emptyGroup(string $name): array
    {
        return ["{$name}_id" => null, "{$name}_perc" => null, "{$name}_cost" => null, "{$name}_note" => null];
    }

    /**
     * @param  array{id: int|null, perc: int|null, cost: string|null, party: mixed}  $group
     * @return array<string, mixed>
     */
    private function flatten(string $name, array $group): array
    {
        return ["{$name}_id" => $group['id'], "{$name}_perc" => $group['perc'], "{$name}_cost" => $group['cost'], "{$name}_note" => null];
    }
}
