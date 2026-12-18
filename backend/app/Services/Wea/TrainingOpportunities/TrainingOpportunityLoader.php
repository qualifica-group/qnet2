<?php

declare(strict_types=1);

namespace App\Services\Wea\TrainingOpportunities;

use App\Models\OperationalSite;
use App\Models\PersonalData;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Loads the context of one page of opportunities: one query per source, never per row.
 */
final class TrainingOpportunityLoader
{
    private const string CHANNEL_EMAIL = 'email';

    private const string CHANNEL_PHONE = 'phone';

    /**
     * @param  Collection<int, object>  $opportunities  rows of `opportunities`
     */
    public function load(Collection $opportunities): TrainingOpportunityContext
    {
        // Step 1: the learner (anagrafica of the opportunity) with residence and channels
        $registryIds = $opportunities->pluck('registry_id')->unique()->values()->all();
        $learners = DB::table('personal_data')
            ->where('personable_type', (new Registry)->getMorphClass())
            ->whereIn('personable_id', $registryIds)
            ->get(['id', 'personable_id', 'first_name', 'last_name', 'tax_code'])
            ->keyBy('personable_id')
            ->all();
        $cardIds = array_map(static fn (object $card): int => (int) $card->id, array_values($learners));

        // Step 2: offers (status groups, operator, partner, reporter, business unit)
        $quotes = $this->quotes($opportunities->pluck('id')->all());
        $allQuotes = array_merge(...array_values($quotes) ?: [[]]);

        // Step 3: managers and the people referenced by the opportunity and its offers
        $assigned = $this->assignedUsers($opportunities->pluck('id')->all());
        $userIds = [...array_values($assigned), ...array_map(static fn (object $q): ?int => $q->operator_id, $allQuotes)];
        $referentIds = [
            ...$opportunities->flatMap(static fn (object $o): array => [$o->referent_id, $o->commercial_id, $o->reporter_id])->all(),
            ...array_map(static fn (object $q): ?int => $q->commercial_partner_id, $allQuotes),
            ...array_map(static fn (object $q): ?int => $q->reporter_id, $allQuotes),
        ];

        return new TrainingOpportunityContext(
            registries: DB::table('registries')->whereIn('id', $registryIds)->get(['id', 'old_id', 'name'])->keyBy('id')->all(),
            learners: $learners,
            residences: $this->residences($cardIds),
            contacts: $this->contacts($cardIds),
            quotes: $quotes,
            groups: $this->groups($quotes),
            assignedUsers: $assigned,
            sites: $this->sites($opportunities->pluck('operational_site_id')->all()),
            businessUnits: $this->businessUnits(array_map(static fn (object $q): ?int => $q->company_site_id, $allQuotes)),
            users: PersonDirectory::load('users', (new User)->getMorphClass(), $userIds),
            referents: PersonDirectory::load('referents', (new Referent)->getMorphClass(), $referentIds),
        );
    }

    /**
     * @param  list<int>  $opportunityIds
     * @return array<int, list<object>>
     */
    private function quotes(array $opportunityIds): array
    {
        return DB::table('quotes')
            ->join('quote_workflow_statuses as qws', 'qws.id', '=', 'quotes.quote_workflow_status_id')
            ->whereIn('quotes.opportunity_id', $opportunityIds)
            ->orderBy('quotes.id')
            ->get([
                'quotes.id', 'quotes.opportunity_id', 'quotes.operator_id', 'quotes.commercial_partner_id',
                'quotes.reporter_id', 'quotes.company_site_id', 'quotes.next_callback_at', 'qws.group as status_group',
            ])
            ->groupBy('opportunity_id')
            ->map(static fn (Collection $rows): array => $rows->all())
            ->all();
    }

    /**
     * @param  array<int, list<object>>  $quotes
     * @return array<int, list<string>>
     */
    private function groups(array $quotes): array
    {
        return array_map(
            static fn (array $rows): array => array_values(array_unique(array_map(static fn (object $q): string => $q->status_group, $rows))),
            $quotes,
        );
    }

    /**
     * @param  list<int>  $opportunityIds
     * @return array<int, int>
     */
    private function assignedUsers(array $opportunityIds): array
    {
        return DB::table('opportunity_user')
            ->whereIn('opportunity_id', $opportunityIds)
            ->where('position', TrainingOpportunityCatalogue::ASSIGNED_MANAGER_POSITION)
            ->pluck('user_id', 'opportunity_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * @param  list<int>  $cardIds
     * @return array<int, array{city: ?string, province: ?string}>
     */
    private function residences(array $cardIds): array
    {
        $rows = DB::table('addresses as a')
            ->leftJoin('cities as c', 'c.id', '=', 'a.city_id')
            ->leftJoin('provinces as p', 'p.id', '=', 'a.province_id')
            ->where('a.addressable_type', (new PersonalData)->getMorphClass())
            ->whereIn('a.addressable_id', $cardIds)
            ->orderByDesc('a.is_primary')
            ->orderBy('a.id')
            ->get(['a.addressable_id', 'c.name as city', 'p.name as province']);

        $residences = [];

        foreach ($rows as $row) {
            $residences[(int) $row->addressable_id] ??= ['city' => $row->city, 'province' => $row->province];
        }

        return $residences;
    }

    /**
     * @param  list<int>  $cardIds
     * @return array<int, array{email: ?string, phone: ?string}>
     */
    private function contacts(array $cardIds): array
    {
        $rows = DB::table('contacts')
            ->where('contactable_type', (new PersonalData)->getMorphClass())
            ->whereIn('contactable_id', $cardIds)
            ->whereIn('type', [self::CHANNEL_EMAIL, self::CHANNEL_PHONE])
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get(['contactable_id', 'type', 'value']);

        $contacts = [];

        foreach ($rows as $row) {
            $contacts[(int) $row->contactable_id][$row->type] ??= $row->value;
        }

        return array_map(
            static fn (array $channels): array => ['email' => $channels[self::CHANNEL_EMAIL] ?? null, 'phone' => $channels[self::CHANNEL_PHONE] ?? null],
            $contacts,
        );
    }

    /**
     * @param  list<?int>  $siteIds
     * @return array<int, object>
     */
    private function sites(array $siteIds): array
    {
        return DB::table('operational_sites as s')
            ->leftJoin('addresses as a', function ($join): void {
                $join->on('a.addressable_id', '=', 's.id')
                    ->where('a.addressable_type', (new OperationalSite)->getMorphClass())
                    ->where('a.is_primary', true);
            })
            ->whereIn('s.id', array_filter($siteIds))
            ->get(['s.id', 's.old_id', 's.alias', 'a.line1'])
            ->keyBy('id')
            ->all();
    }

    /**
     * @param  list<?int>  $companySiteIds
     * @return array<int, object>
     */
    private function businessUnits(array $companySiteIds): array
    {
        return DB::table('company_sites')
            ->whereIn('id', array_filter($companySiteIds))
            ->get(['id', 'old_id', 'name'])
            ->keyBy('id')
            ->all();
    }
}
