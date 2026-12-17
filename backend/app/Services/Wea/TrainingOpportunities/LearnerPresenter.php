<?php

declare(strict_types=1);

namespace App\Services\Wea\TrainingOpportunities;

use App\Models\Province;
use App\Services\Wea\Support\LegacyProvinceCatalog;
use App\Support\Geo\GeoNameLocalizer;
use Illuminate\Support\Carbon;

/**
 * The `discenti[]` item of the legacy response. qnet-2 keeps the learner as the opportunity's
 * anagrafica (personal data, residence, channels) and the request data on the offer (operator,
 * partner, reporter, callback). The course data of `pre_info_formaziones` (tipo_corso, annualita,
 * cpi, corso, stato, sede, dates and hours) has no qnet-2 source and stays empty.
 */
final class LearnerPresenter
{
    /**
     * @param  list<object>  $offers  offers of the opportunity, oldest first
     * @return array<string, mixed>
     */
    public function present(object $opportunity, object $learner, array $offers, TrainingOpportunityContext $context): array
    {
        $offer = $offers[0] ?? null;
        $residence = $context->residences[$learner->id] ?? null;
        $channels = $context->contacts[$learner->id] ?? null;
        $operatorId = $offer?->operator_id;

        return [
            'id' => null,
            'cognome' => $learner->last_name,
            'nome' => $learner->first_name,
            'codice_fiscale' => $learner->tax_code,
            'email' => $channels['email'] ?? null,
            'telefono' => $channels['phone'] ?? null,
            'tipo_corso' => null,
            'annualita' => null,
            'provincia_residenza' => self::plate($residence['province'] ?? null),
            'comune_residenza' => self::city($residence['city'] ?? null),
            'cpi' => null,
            'corso_interesse' => null,
            'nome_corso_edizione' => null,
            'stato_corso_formazione' => null,
            'id_operatore' => $context->users->legacyId($operatorId),
            'operatore_nome' => $context->users->fullName($operatorId),
            'id_stato' => null,
            'stato_nome' => null,
            'sede' => null,
            'data_inizio_corso' => null,
            'data_fine_corso' => null,
            'num_ore_totali_corso' => null,
            'partner_commerciale' => $context->referents->fullName($offer?->commercial_partner_id),
            'partner_commerciale_id' => $context->referents->legacyId($offer?->commercial_partner_id),
            'fonte' => $context->referents->fullName($offer?->reporter_id ?? $opportunity->reporter_id),
            'data_richiamo' => $offer?->next_callback_at === null ? null : Carbon::parse($offer->next_callback_at)->format('Y-m-d'),
            'created_at' => Carbon::parse($opportunity->created_at)->setTimezone(TrainingOpportunityCatalogue::LEGACY_TIMEZONE)->toIso8601String(),
        ];
    }

    /** Plate code of a province stored by its English name; null when unknown. */
    public static function plate(?string $province): ?string
    {
        return $province === null
            ? null
            : LegacyProvinceCatalog::forProvince((new Province)->forceFill(['name' => $province]))['sigla'] ?? null;
    }

    /** Italian name in upper case, as the legacy wrote the comune. */
    public static function city(?string $name): ?string
    {
        $italian = GeoNameLocalizer::toItalian($name);

        return $italian === null ? null : mb_strtoupper($italian);
    }
}
