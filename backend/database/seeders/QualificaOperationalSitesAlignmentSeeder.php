<?php

namespace Database\Seeders;

use App\DataObjects\PersonalData\CreateAddress;
use App\Models\Address;
use App\Models\City;
use App\Models\Country;
use App\Models\OperationalSite;
use App\Services\AddressService;
use App\Services\Deletion\InUseGuard;
use App\Services\Deletion\UsageMap;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * One-shot (user request 2026-12-01, file "Confronto_sedi_qnet"): aligns the
 * Sedi operative to the company's official list.
 *
 *  - ADDRESSES: the address written as in the list.
 *  - MERGES: the two duplicates the list names (same address as the kept
 *    site) hand every record over to the kept site and are deleted.
 *  - REMOVALS: deleted when nothing uses them, otherwise deactivated (an
 *    inactive site stays on its records and leaves the pickers).
 *  - RENAMES: active sites sharing an alias get a number (Messina 1, 2).
 *  - CREATIONS: the new sites; the alias takes the next number when the city
 *    already has a site (Roma -> "Roma - 5"). A site already created by an
 *    earlier run only gets its postal code aligned.
 *
 * Sites are identified by id, as read on the production copy, with the alias
 * checked: on a database where an id names another site the seeder stops and
 * changes nothing. Every step is idempotent, so a second run changes nothing.
 * Run with `php artisan db:seed --class=QualificaOperationalSitesAlignmentSeeder --force`.
 */
class QualificaOperationalSitesAlignmentSeeder extends Seeder
{
    /** [id, alias, line1, postal code (null = unchanged)]. */
    public const array ADDRESSES = [
        [1, 'FRATTAMAGGIORE 1 (HQ)', 'Via Sepano, Lotto 28', null],
        [5, 'Avellino', 'Largo Salvatore Scoca, 2', null],
        [7, 'Benevento 1', 'Via Colonnette, 20', null],
        [10, 'Bologna 1', 'Via Piero Gobetti, 52', null],
        [14, 'Cardito', 'Via Madre Teresa di Calcutta, 4', null],
        [17, 'Caserta', 'Via Maggiore Salvatore Arena', null],
        [20, 'Cassino', "Via Gabriele D'Annunzio, 69", null],
        [22, 'Catania', 'Via Muscatello, 21', null],
        [23, 'Catanzaro', 'Viale Vincenzo De Filippis, 38', null],
        [25, 'Comiso 2', 'Via dei Faggi, 42', null],
        [26, 'Fonte Nuova', 'Via II Giugno SNC, incrocio Piazzale Europa', null],
        [28, 'Gela', 'Via Alessandro Manzoni, 100', null],
        [29, 'Giugliano in Campania', 'Via Antonio De Curtis', null],
        [31, 'Grumello del Monte', 'Piazza Invalidi del Lavoro, 25', null],
        [35, 'Mazzarino', 'Via Antonio Meucci, snc', null],
        [36, 'Melfi', 'Via Aldo Moro, 48', null],
        [41, 'Mondragone', 'Via Caserta, 49', null],
        [44, 'Nettuno', "Via Augusto D'Andrea, 4", null],
        [46, 'Nola', 'Via Onorevole Francesco Napolitano, 25', null],
        [49, 'Palermo', 'Via Ausonia, 122', null],
        [51, 'Pero', 'Via Figino, 22', null],
        [56, 'Riesi', 'Via Principe Umberto, 64', null],
        [64, 'Roma 4', 'Via Quirino Majorana, 98', null],
        [65, 'San Nicandro Garganico', 'Via Mons. Alfio Amabile Androver, 25', '71015'],
        [73, 'Viterbo', 'Via Tarconte, 30', null],
    ];

    /** Duplicate => kept, each as [id, alias]. */
    public const array MERGES = [
        [[63, 'Roma - 3'], [62, 'Roma - 2']],
        [[57, 'Riesi'], [56, 'Riesi']],
    ];

    /** [id, alias]: deleted when unused, deactivated otherwise. */
    public const array REMOVALS = [
        [3, 'Acate'], [8, 'Benevento 2'], [11, 'Caltagirone'], [12, 'Caltanissetta'],
        [13, 'Cancello ed Arnone'], [18, 'Caserta 2'], [19, 'Casoria'], [24, 'Comiso 1'],
        [30, "Godega di Sant'Urbano"], [34, 'Matera'], [37, 'Melfi 2'], [42, 'Mussomeli'],
        [43, 'Napoli'], [45, 'Niscemi'], [47, 'Pagani 1'], [48, 'Pagani 2'],
        [50, 'Palermo (ex?)'], [54, 'Ragusa'], [55, 'Ravanusa'], [58, 'Riesi'],
        [59, 'Riesi'], [60, 'Roma'], [66, 'Serra di Falco'], [67, 'Sestu'],
        [68, 'Solarino'], [70, 'Teverola'], [71, 'Villa di Briano'], [75, 'Vittoria'],
        [76, 'XXX - REMOTO'], [77, 'ZZZ - NON RILEVANTE'],
    ];

    /** [id, current alias, new alias]. */
    public const array RENAMES = [
        [38, 'Messina', 'Messina 1'],
        [39, 'Messina', 'Messina 2'],
    ];

    /** [alias base, city name in the geo table, line1, postal code]. */
    public const array CREATIONS = [
        ['Gaeta', 'Gaeta', 'Via San Nilo, 12', '04024'],
        ['Pomezia', 'Pomezia', 'Via Orvieto, 4', '00071'],
        ['Roma', 'Rome', 'Via di Affogalasino, 40', '00148'],
        ['Roma', 'Rome', 'Via Ludovico di Monreale, 36', '00152'],
    ];

    private const string COUNTRY_ISO2 = 'IT';

    /**
     * Pivot tables whose (owner, site) pair is unique: a merge drops the
     * duplicate's row when the owner is already linked to the kept site.
     */
    private const array PIVOT_OWNERS = [
        'business_function_operational_site' => 'business_function_id',
        'company_closure_operational_site' => 'company_closure_id',
        'employment_profile_operational_site' => 'employment_profile_id',
    ];

    /** @var array<string, int> */
    private array $totals = ['addresses' => 0, 'merged' => 0, 'moved' => 0, 'deleted' => 0, 'deactivated' => 0, 'renamed' => 0, 'created' => 0];

    public function __construct(
        private readonly InUseGuard $inUseGuard,
        private readonly AddressService $addresses,
    ) {}

    public function run(): void
    {
        DB::transaction(function (): void {
            // Step 1: addresses written as in the official list
            $this->alignAddresses();
            // Step 2: the named duplicates hand their records over and go
            $this->mergeDuplicates();
            // Step 3: the sites to remove, deleted only when unused
            $this->removeSites();
            // Step 4: one number per active site sharing an alias
            $this->renameSites();
            // Step 5: the new sites, numbered after the existing ones of their city
            $this->createSites();
        });

        $this->command?->info(sprintf(
            'Indirizzi corretti: %d. Doppioni uniti: %d (record spostati: %d). Eliminate: %d. Disattivate: %d. Rinominate: %d. Create: %d.',
            ...array_values($this->totals),
        ));
    }

    private function alignAddresses(): void
    {
        foreach (self::ADDRESSES as [$id, $alias, $line1, $postalCode]) {
            $address = $this->site($id, $alias, required: true)->addresses()->firstOrFail();
            $address->fill(['line1' => $line1, 'postal_code' => $postalCode ?? $address->postal_code]);

            if ($address->isDirty()) {
                $address->save();
                $this->totals['addresses']++;
            }
        }
    }

    private function mergeDuplicates(): void
    {
        foreach (self::MERGES as [[$duplicateId, $duplicateAlias], [$keptId, $keptAlias]]) {
            $duplicate = $this->site($duplicateId, $duplicateAlias, required: false);
            $kept = $this->site($keptId, $keptAlias, required: true);

            if ($duplicate === null) {
                continue;
            }

            $this->totals['moved'] += $this->moveReferences($duplicate->id, $kept->id);
            $duplicate->delete();
            $this->totals['merged']++;
        }
    }

    private function moveReferences(int $fromId, int $toId): int
    {
        $moved = 0;

        foreach (array_keys(UsageMap::USAGES['operational_sites']) as $reference) {
            [$table, $column] = explode('.', $reference);

            if (array_key_exists($table, self::PIVOT_OWNERS)) {
                // Read first: MySQL refuses a DELETE whose subquery reads the same table
                $owner = self::PIVOT_OWNERS[$table];
                $linkedToKept = DB::table($table)->where($column, $toId)->pluck($owner)->all();
                DB::table($table)->where($column, $fromId)->whereIn($owner, $linkedToKept)->delete();
            }

            $moved += DB::table($table)->where($column, $fromId)->update([$column => $toId]);
        }

        return $moved;
    }

    private function removeSites(): void
    {
        foreach (self::REMOVALS as [$id, $alias]) {
            $site = $this->site($id, $alias, required: false);

            if ($site === null) {
                continue;
            }

            if (array_sum($this->inUseGuard->usageCounts($site)) === 0) {
                $site->delete();
                $this->totals['deleted']++;
            } elseif ($site->is_active) {
                $site->update(['is_active' => false]);
                $this->totals['deactivated']++;
            }
        }
    }

    private function renameSites(): void
    {
        foreach (self::RENAMES as [$id, $alias, $newAlias]) {
            $site = OperationalSite::query()->find($id);

            if ($site?->alias === $newAlias) {
                continue;
            }

            $this->site($id, $alias, required: true)->update(['alias' => $newAlias]);
            $this->totals['renamed']++;
        }
    }

    private function createSites(): void
    {
        $countryId = Country::query()->where('iso2', self::COUNTRY_ISO2)->valueOrFail('id');

        foreach (self::CREATIONS as [$aliasBase, $cityName, $line1, $postalCode]) {
            $city = City::query()->where('country_id', $countryId)->where('name', $cityName)->first()
                ?? throw new RuntimeException(sprintf('Comune "%s" non trovato: seeder interrotto.', $cityName));

            $existing = $this->siteAddressAt($city->id, $line1);

            if ($existing !== null) {
                $this->alignPostalCode($existing, $postalCode);

                continue;
            }

            $site = OperationalSite::query()->create(['alias' => $this->nextAlias($aliasBase), 'is_active' => true]);
            $this->addresses->createFor($site, new CreateAddress(
                line1: $line1,
                postalCode: $postalCode,
                cityId: $city->id,
                provinceId: $city->province_id,
                stateId: $city->state_id,
                countryId: $countryId,
                isPrimary: true,
            ));
            $this->totals['created']++;
        }
    }

    private function siteAddressAt(int $cityId, string $line1): ?Address
    {
        return Address::query()
            ->where('addressable_type', (new OperationalSite)->getMorphClass())
            ->where('city_id', $cityId)
            ->where('line1', $line1)
            ->first();
    }

    private function alignPostalCode(Address $address, string $postalCode): void
    {
        if ($address->postal_code !== $postalCode) {
            $address->update(['postal_code' => $postalCode]);
            $this->totals['addresses']++;
        }
    }

    /**
     * The base alone when no site carries it yet, otherwise "base - N" with N
     * one past the highest number in use ("Roma" counts as 1, "Roma 4" as 4).
     */
    private function nextAlias(string $base): string
    {
        $pattern = '/^'.preg_quote($base, '/').'(?:\s*-?\s*(\d+))?$/iu';
        $highest = 0;

        foreach (OperationalSite::query()->where('alias', 'like', $base.'%')->pluck('alias') as $alias) {
            if (preg_match($pattern, trim((string) $alias), $match) === 1) {
                $highest = max($highest, (int) ($match[1] ?? 1));
            }
        }

        return $highest === 0 ? $base : sprintf('%s - %d', $base, $highest + 1);
    }

    private function site(int $id, string $alias, bool $required): ?OperationalSite
    {
        $site = OperationalSite::query()->find($id);

        if ($site === null && ! $required) {
            return null;
        }

        if ($site?->alias !== $alias) {
            throw new RuntimeException(sprintf('La sede %d non e\' "%s": seeder interrotto.', $id, $alias));
        }

        return $site;
    }
}
