<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\DataObjects\PersonalData\CreatePersonalData;
use App\DataObjects\Referents\CreateReferentData;
use App\DataObjects\Users\ProfileData;
use App\Enums\PersonalDataTypeEnum;
use App\Enums\ReferentContactScopeEnum;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\Referent;
use App\Models\ReferentType;
use App\Models\User;
use App\Services\ReferentService;
use App\Services\UserService;
use Database\Seeders\QualificaCatalog\LegacyCommercialPartnerCatalogue;
use Database\Seeders\Support\ReferentNameIndex;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One-shot of 2026-12-15: the reporter ("Segnalatore") of the GOL learners' offers,
 * which the legacy keeps as free text on the learner (`pre_info_formaziones.segnalatore`)
 * and the import never carried over. Unlike the commercial partner no G.A.3 is
 * checked (user rule 2026-12-15): a name that exists is linked, otherwise created.
 * `php artisan db:seed --class=QualificaLegacyReporterSeeder --force`
 *
 * assets/legacy-opportunity-reporters.json holds, per legacy name, the legacy
 * opportunity ids and the referent the client's staff indicated in
 * qnet2-partner-segnalatore-commesse-2026-12-03.xlsx ("Segnalatori univoci",
 * Abbinabile = Si), when any. The referent is that one; otherwise the referent with
 * the same name (case, accents, punctuation and word order ignored); otherwise a new
 * external "Segnalatore" referent with the legacy text as name, channels ("Social",
 * "Sito web") included (user decision 2026-12-15). When several referents share the
 * name none is picked (user rule 2026-12-15, "non deve essere abbinato al primo"): the
 * one the user chose for the same name as commercial partner, else the Segnalatore
 * referent this seeder created, else a new one. Spellings of one name share one
 * referent. An offer without a reporter is written, and one holding another namesake
 * of the name (the earlier "most used" pick) is corrected; without `updated_at` nor
 * activity log, like the import. No reporter commission rule covers the training
 * offers. A second run changes nothing.
 */
final class QualificaLegacyReporterSeeder extends Seeder
{
    public const string DATA_FILE = __DIR__.'/assets/legacy-opportunity-reporters.json';

    public const string REFERENT_TYPE = 'Segnalatore';

    private const int CHUNK = 500;

    /** @var array<string, int> */
    private array $totals = ['assigned' => 0, 'replaced' => 0, 'kept' => 0, 'not_migrated' => 0, 'file' => 0, 'matched' => 0, 'created' => 0];

    /** @var array<string, int> name key => referent id */
    private array $resolved = [];

    /** @var array<string, int>|null */
    private ?array $partnerChoices = null;

    public function __construct(
        private readonly ReferentService $referents,
        private readonly ReferentNameIndex $names,
    ) {}

    public function run(): void
    {
        $actor = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', UserService::PRIVILEGED_ROLE))
            ->orderBy('id')
            ->first();

        if ($actor === null) {
            $this->command?->warn('Segnalatori non allineati: nessun super-admin con cui creare i referenti.');

            return;
        }

        $typeId = ReferentType::query()->where('name', self::REFERENT_TYPE)->value('id');

        /** @var array<string, array{referent: int|null, opportunities: list<int>}> $entries */
        $entries = json_decode((string) file_get_contents(self::DATA_FILE), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($entries, $actor, $typeId): void {
            foreach ($entries as $name => $entry) {
                // Step 1: the offers without a reporter or holding a namesake of the name
                $offers = Quote::query()->whereIn('opportunity_id', $this->opportunityIds($entry['opportunities']));
                $namesakes = $this->namesakes((string) $name, $entry['referent']);
                $this->totals['kept'] += (clone $offers)->whereNotNull('reporter_id')->count();

                if (! (clone $offers)->where(fn ($query) => $query->whereNull('reporter_id')->orWhereIn('reporter_id', $namesakes))->exists()) {
                    continue;
                }

                // Step 2: the referent indicated, found by name or created
                $referentId = $this->referent((string) $name, $entry['referent'], $actor, $typeId);

                // Step 3: toBase(): no `updated_at`, no model events, so no activity log entry
                $this->totals['assigned'] += (clone $offers)->whereNull('reporter_id')->toBase()->update(['reporter_id' => $referentId]);
                $replaced = (clone $offers)->whereIn('reporter_id', array_diff($namesakes, [$referentId]))->toBase()->update(['reporter_id' => $referentId]);
                $this->totals['replaced'] += $replaced;
                $this->totals['kept'] -= $replaced;
            }
        });

        $this->command?->info(sprintf(
            'Segnalatori: %d offerte assegnate, %d corrette (omonimo scelto prima), %d gia\' con un segnalatore tenute, %d opportunita\' legacy non migrate. Referenti: %d indicati nel file, %d trovati per nome, %d creati.',
            $this->totals['assigned'], $this->totals['replaced'], $this->totals['kept'], $this->totals['not_migrated'],
            $this->totals['file'], $this->totals['matched'], $this->totals['created'],
        ));
    }

    /**
     * @param  list<int>  $oldIds
     * @return list<int>
     */
    private function opportunityIds(array $oldIds): array
    {
        $ids = [];

        foreach (array_chunk($oldIds, self::CHUNK) as $chunk) {
            array_push($ids, ...Opportunity::query()->whereIn('old_id', $chunk)->pluck('id')->all());
        }

        $this->totals['not_migrated'] += count($oldIds) - count($ids);

        return $ids;
    }

    private function referent(string $name, ?int $indicatedId, User $actor, ?int $typeId): int
    {
        $key = ReferentNameIndex::key($name);

        if (isset($this->resolved[$key])) {
            return $this->resolved[$key];
        }

        if ($indicatedId !== null && Referent::query()->whereKey($indicatedId)->exists()) {
            $this->totals['file']++;

            return $this->resolved[$key] = $indicatedId;
        }

        $matches = $this->names->find($name);
        $found = count($matches) === 1 ? $matches[0] : $this->decidedNamesake($key, $matches, $typeId);

        if ($found !== null) {
            $this->totals['matched']++;

            return $this->resolved[$key] = $found;
        }

        $this->totals['created']++;
        $referentId = $this->referents->create(
            $actor,
            new CreateReferentData(referentTypeId: $typeId, contactScope: ReferentContactScopeEnum::External->value, notes: null),
            new ProfileData(card: new CreatePersonalData(type: PersonalDataTypeEnum::Individual, firstName: $name)),
        )->id;
        $this->names->remember($name, $referentId);

        return $this->resolved[$key] = $referentId;
    }

    /**
     * The referents sharing a name without a file indication: an offer holding one of
     * them got it from the earlier "most used" pick and is corrected.
     *
     * @return list<int>
     */
    private function namesakes(string $name, ?int $indicatedId): array
    {
        $matches = $this->names->find($name);

        return $indicatedId === null && count($matches) > 1 ? $matches : [];
    }

    /**
     * Among namesakes only a decided one: the commercial partner the user chose for
     * the same name, else the single Segnalatore referent (the one this seeder created).
     *
     * @param  list<int>  $matches
     */
    private function decidedNamesake(string $key, array $matches, ?int $typeId): ?int
    {
        $partner = $this->partnerChoices()[$key] ?? null;

        if ($partner !== null && in_array($partner, $matches, true)) {
            return $partner;
        }

        $reporters = $typeId === null ? [] : Referent::query()->whereKey($matches)
            ->where('referent_type_id', $typeId)->pluck('id')->all();

        return count($reporters) === 1 ? $reporters[0] : null;
    }

    /**
     * @return array<string, int> name key => referent the user chose as commercial partner
     */
    private function partnerChoices(): array
    {
        if ($this->partnerChoices === null) {
            $this->partnerChoices = [];

            foreach (LegacyCommercialPartnerCatalogue::REFERENTS as $name => $referentId) {
                $this->partnerChoices[ReferentNameIndex::key((string) $name)] = $referentId;
            }
        }

        return $this->partnerChoices;
    }
}
