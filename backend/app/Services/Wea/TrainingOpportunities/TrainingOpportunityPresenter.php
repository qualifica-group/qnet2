<?php

declare(strict_types=1);

namespace App\Services\Wea\TrainingOpportunities;

use App\Services\Wea\Support\LegacyFormat;
use Illuminate\Support\Carbon;

/**
 * One item of GET /api/wea/opportunities/formazione: the legacy `Opportunity::toArray()` with its
 * relations (`business_unit` replaces the int column), the aggregates and `discenti[]`, then the
 * qnet-2 keys `qnet2_id`, `origine`, `customer_qnet2_id` (spec 0464 D-2/D-3).
 */
final class TrainingOpportunityPresenter
{
    /** Legacy `Opportunity.value` is DECIMAL(10,3). */
    private const int VALUE_SCALE = 3;

    public function __construct(private readonly LearnerPresenter $learners) {}

    /**
     * @return array<string, mixed>
     */
    public function present(object $opportunity, TrainingOpportunityContext $context): array
    {
        $registry = $context->registries[$opportunity->registry_id] ?? null;
        $offers = $context->quotes[$opportunity->id] ?? [];
        $fase = FaseResolver::resolve($context->groups[$opportunity->id] ?? []);
        $learner = $context->learners[$opportunity->registry_id] ?? null;
        $assignedId = $context->assignedUsers[$opportunity->id] ?? null;
        $site = $context->sites[$opportunity->operational_site_id] ?? null;
        $unit = $this->businessUnit($offers, $context);
        $discenti = $learner === null ? [] : [$this->learners->present($opportunity, $learner, $offers, $context)];

        return [
            'id' => $opportunity->old_id === null ? null : (int) $opportunity->old_id,
            'title' => LegacyFormat::name($opportunity->name),
            'description' => null,
            'customer_id' => $registry?->old_id === null ? null : (int) $registry->old_id,
            'contact_id' => $context->referents->legacyId($opportunity->referent_id),
            'status' => $fase['id'],
            'date_start' => LegacyFormat::date($opportunity->start_date, LegacyFormat::DATE_DMY),
            'date_end' => LegacyFormat::date($opportunity->expected_close_date, LegacyFormat::DATE_DMY),
            'value' => $opportunity->estimated_value === null
                ? null
                : number_format((float) $opportunity->estimated_value, self::VALUE_SCALE, '.', ''),
            'assigned_to' => $context->users->legacyId($assignedId),
            'commerciale_id' => $context->referents->legacyId($opportunity->commercial_id),
            'segnalatore_id' => $context->referents->legacyId($opportunity->reporter_id),
            'business_unit' => $unit === null ? null : ['id' => $unit->old_id === null ? null : (int) $unit->old_id, 'name' => LegacyFormat::name($unit->name)],
            'sede_id' => $site?->old_id === null ? null : (int) $site->old_id,
            'source' => null,
            'created_at' => LegacyFormat::timestamp(Carbon::parse($opportunity->created_at)),
            'updated_at' => LegacyFormat::timestamp(Carbon::parse($opportunity->updated_at)),
            'fase' => $fase,
            'company' => $this->company($registry, $learner, $context),
            'assigned' => $context->users->relation($assignedId),
            'commerciale' => $context->referents->relation($opportunity->commercial_id),
            'segnalatore' => $context->referents->relation($opportunity->reporter_id),
            'sede_operativa' => $site === null ? null : [
                'id' => $site->old_id === null ? null : (int) $site->old_id,
                'comune' => $site->alias,
                'indirizzo' => $site->line1,
            ],
            ...$this->aggregates($discenti),
            'discenti' => $discenti,
            'qnet2_id' => (int) $opportunity->id,
            'origine' => LegacyFormat::origin($opportunity->old_id === null ? null : (int) $opportunity->old_id),
            'customer_qnet2_id' => (int) $opportunity->registry_id,
        ];
    }

    /**
     * @param  list<object>  $offers
     */
    private function businessUnit(array $offers, TrainingOpportunityContext $context): ?object
    {
        foreach ($offers as $offer) {
            if ($offer->company_site_id !== null && isset($context->businessUnits[$offer->company_site_id])) {
                return $context->businessUnits[$offer->company_site_id];
            }
        }

        return null;
    }

    /**
     * The legacy `company:id,name,city,phone,email` with the six null `$appends` of its model.
     *
     * @return array<string, mixed>|null
     */
    private function company(?object $registry, ?object $learner, TrainingOpportunityContext $context): ?array
    {
        if ($registry === null) {
            return null;
        }

        $residence = $learner === null ? null : ($context->residences[$learner->id] ?? null);
        $channels = $learner === null ? null : ($context->contacts[$learner->id] ?? null);

        return [
            'id' => $registry->old_id === null ? null : (int) $registry->old_id,
            'name' => LegacyFormat::name($registry->name),
            'city' => LearnerPresenter::city($residence['city'] ?? null),
            'phone' => $channels['phone'] ?? null,
            'email' => $channels['email'] ?? null,
            'assigned' => null,
            'assigned2' => null,
            'supervisore' => null,
            'commerciale' => null,
            'segnalatore' => null,
            'address_line' => null,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $discenti
     * @return array<string, mixed>
     */
    private function aggregates(array $discenti): array
    {
        $column = static fn (string $key): array => array_values(array_unique(array_filter(array_column($discenti, $key))));
        $sorted = static function (array $values): array {
            sort($values);

            return $values;
        };
        $operators = [];

        foreach ($discenti as $discente) {
            if ($discente['operatore_nome'] !== null) {
                $operators[$discente['id_operatore'] ?? 'native:'.$discente['operatore_nome']] = [
                    'id' => $discente['id_operatore'],
                    'name' => $discente['operatore_nome'],
                ];
            }
        }

        return [
            'discenti_count' => count($discenti),
            'tipi_corso' => $column('tipo_corso'),
            'annualita' => $column('annualita'),
            'corsi' => $column('nome_corso_edizione'),
            'province' => $sorted($column('provincia_residenza')),
            'cpi_list' => $sorted($column('cpi')),
            'operatori' => array_values($operators),
        ];
    }
}
