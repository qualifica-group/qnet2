<?php

declare(strict_types=1);

namespace App\Services\Wea\TrainingOpportunities;

use App\Enums\PersonalDataTypeEnum;
use App\Models\PersonalData;
use App\Models\Registry;
use App\Services\Wea\Support\LegacyProvinceCatalog;
use App\Support\Geo\GeoNameLocalizer;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The opportunities GET /api/wea/opportunities/formazione lists: the qnet-2 equivalent of "an
 * opportunity with pre_info_formaziones rows" is an opportunity of the GOL learners category
 * whose anagrafica is a natural person (the learner). Legacy filters are applied through the
 * legacy ids (`old_id`); those on course data qnet-2 does not keep (tipo_corso, annualita, cpi,
 * id_stato, stato_corso_formazione) are accepted and ignored.
 */
final class TrainingOpportunityQuery
{
    /**
     * @param  array<string, mixed>  $filters  validated request input
     */
    public function build(array $filters): Builder
    {
        $query = DB::table('opportunities')
            ->select('opportunities.*')
            ->whereExists(fn (Builder $sub) => $sub->selectRaw('1')
                ->from('opportunity_product_lines as opl')
                ->join('product_categories as pc', 'pc.id', '=', 'opl.product_category_id')
                ->whereColumn('opl.opportunity_id', 'opportunities.id')
                ->where('pc.old_id', TrainingOpportunityCatalogue::LEARNER_CATEGORY_OLD_ID))
            ->whereExists(fn (Builder $sub) => $this->learnerOf($sub)
                ->where('pd.type', PersonalDataTypeEnum::Individual->value));

        $this->applyReferenceFilters($query, $filters);
        $this->applyStatusFilters($query, $filters);
        $this->applyLearnerFilters($query, $filters);

        if (filled($filters['search'] ?? null)) {
            $this->applySearch($query, trim((string) $filters['search']));
        }

        return $query->orderByDesc('opportunities.updated_at')->orderByDesc('opportunities.id');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyReferenceFilters(Builder $query, array $filters): void
    {
        if (isset($filters['customer_id'])) {
            $query->whereIn('opportunities.registry_id', DB::table('registries')->select('id')->where('old_id', (int) $filters['customer_id']));
        }

        if (isset($filters['sede_id'])) {
            $query->whereIn('opportunities.operational_site_id', DB::table('operational_sites')->select('id')->where('old_id', (int) $filters['sede_id']));
        }

        if (isset($filters['assigned_to'])) {
            $query->whereExists(fn (Builder $sub) => $sub->selectRaw('1')
                ->from('opportunity_user as ou')
                ->join('users as u', 'u.id', '=', 'ou.user_id')
                ->whereColumn('ou.opportunity_id', 'opportunities.id')
                ->where('ou.position', TrainingOpportunityCatalogue::ASSIGNED_MANAGER_POSITION)
                ->where('u.old_id', (int) $filters['assigned_to']));
        }

        if (isset($filters['business_unit'])) {
            $query->whereExists(fn (Builder $sub) => $sub->selectRaw('1')
                ->from('quotes as q')
                ->join('company_sites as cs', 'cs.id', '=', 'q.company_site_id')
                ->whereColumn('q.opportunity_id', 'opportunities.id')
                ->where('cs.old_id', (int) $filters['business_unit']));
        }

        if (isset($filters['id_operatore'])) {
            $query->whereExists(fn (Builder $sub) => $sub->selectRaw('1')
                ->from('quotes as q')
                ->join('users as u', 'u.id', '=', 'q.operator_id')
                ->whereColumn('q.opportunity_id', 'opportunities.id')
                ->where('u.old_id', (int) $filters['id_operatore']));
        }
    }

    /**
     * The phase is computed from the offers (FaseResolver), so the filters match exactly the phase
     * shown: an offer in a group of the phase and none in the groups that outrank it.
     *
     * @param  array<string, mixed>  $filters
     */
    private function applyStatusFilters(Builder $query, array $filters): void
    {
        if (isset($filters['status'])) {
            $this->whereFase($query, [(int) $filters['status']]);
        }

        $workflow = (string) ($filters['workflow_status'] ?? '');

        if ($workflow !== '' && $workflow !== 'all') {
            $this->whereFase($query, FaseResolver::fasesWithStatus($workflow));
        }
    }

    /**
     * @param  list<int>  $faseIds
     */
    private function whereFase(Builder $query, array $faseIds): void
    {
        $query->where(function (Builder $any) use ($faseIds): void {
            $any->whereRaw('1 = 0');

            foreach ($faseIds as $faseId) {
                $any->orWhere(fn (Builder $one) => $this->isFase($one, $faseId));
            }
        });
    }

    private function isFase(Builder $query, int $faseId): void
    {
        $query->whereRaw('1 = 0');

        foreach (FaseResolver::groupsOf($faseId) as $group) {
            $query->orWhere(function (Builder $q) use ($group): void {
                $q->whereExists(fn (Builder $sub) => $this->offerInGroups($sub, [$group]));

                $above = FaseResolver::groupsAbove($group);

                if ($above !== []) {
                    $q->whereNotExists(fn (Builder $sub) => $this->offerInGroups($sub, $above));
                }
            });
        }

        if ($faseId === TrainingOpportunityCatalogue::FASE_NEW) {
            $query->orWhereNotExists(fn (Builder $sub) => $sub->selectRaw('1')
                ->from('quotes as q')
                ->whereColumn('q.opportunity_id', 'opportunities.id'));
        }
    }

    /**
     * @param  list<string>  $groups
     */
    private function offerInGroups(Builder $sub, array $groups): Builder
    {
        return $sub->selectRaw('1')
            ->from('quotes as q')
            ->join('quote_workflow_statuses as qws', 'qws.id', '=', 'q.quote_workflow_status_id')
            ->whereColumn('q.opportunity_id', 'opportunities.id')
            ->whereIn('qws.group', $groups);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyLearnerFilters(Builder $query, array $filters): void
    {
        if (filled($filters['provincia_residenza'] ?? null)) {
            $province = $this->provinceNames(trim((string) $filters['provincia_residenza']));

            $query->whereExists(fn (Builder $sub) => $this->learnerOf($sub)
                ->join('addresses as ad', fn ($join) => $join->on('ad.addressable_id', '=', 'pd.id')->where('ad.addressable_type', (new PersonalData)->getMorphClass()))
                ->join('provinces as pr', 'pr.id', '=', 'ad.province_id')
                ->whereIn(DB::raw('lower(pr.name)'), $province));
        }
    }

    /**
     * Lower-cased English names a plate code, an Italian or an English province name stands for.
     *
     * @return list<string>
     */
    private function provinceNames(string $value): array
    {
        $known = LegacyProvinceCatalog::forCode(mb_strtoupper($value));
        $names = [$value, GeoNameLocalizer::toEnglish($value)];

        if ($known !== null) {
            $names[] = $known['provincia'];
            $names[] = GeoNameLocalizer::toEnglish($known['provincia']);
        }

        return array_values(array_unique(array_map(mb_strtolower(...), $names)));
    }

    private function applySearch(Builder $query, string $term): void
    {
        $like = '%'.$term.'%';

        $query->where(function (Builder $q) use ($like): void {
            $q->where('opportunities.name', 'like', $like)
                ->orWhere('opportunities.old_id', 'like', $like)
                ->orWhereExists(fn (Builder $sub) => $this->learnerOf($sub)
                    ->where(fn (Builder $pd) => $pd->where('pd.last_name', 'like', $like)
                        ->orWhere('pd.first_name', 'like', $like)
                        ->orWhere('pd.tax_code', 'like', $like)));
        });
    }

    /** The personal-data card of the opportunity's anagrafica (the learner). */
    private function learnerOf(Builder $sub): Builder
    {
        return $sub->selectRaw('1')
            ->from('personal_data as pd')
            ->where('pd.personable_type', (new Registry)->getMorphClass())
            ->whereColumn('pd.personable_id', 'opportunities.registry_id');
    }
}
