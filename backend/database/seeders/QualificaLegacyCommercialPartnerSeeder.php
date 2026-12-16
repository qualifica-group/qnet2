<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Migrations\Support\ExternalApiClient;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\User;
use App\Services\UserService;
use Database\Seeders\Support\LegacyLearnerCommissionWriter;
use Database\Seeders\Support\LegacyLearnerTaxCodeWriter;
use Database\Seeders\Support\LegacyPartnerReferents;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One-shot of 2026-12-15 (spec 0427 D-8 revised): the commercial partner of the GOL
 * learners' offers and their partner commissions, which the legacy keeps on the
 * learner (`pre_info_formaziones`) and the import never carried over.
 * `php artisan db:seed --class=QualificaLegacyCommercialPartnerSeeder --force`
 *
 * The legacy decides first (user rule 2026-12-15): where its hand-written partner
 * is the G.A.3 of the learner's opportunity, that user's referent is the partner of
 * the opportunity's offers. The other offers take the referent the client's staff
 * indicated in qnet2-partner-segnalatore-commesse-2026-12-03.xlsx (legacy name =>
 * offer codes in assets/legacy-commercial-partners.json, choices in
 * LegacyCommercialPartnerCatalogue); the offers left out of that file take the name
 * the legacy wrote on the learner (assets/legacy-opportunity-partners.json), through
 * the same catalogue. The commissions are copied as the legacy has
 * them. The learner's registry card without a tax code takes the legacy one (user
 * decision 2026-12-15: fixed here, not in the legacy). Only an offer without a partner,
 * a tax code without a commission row and a card without a tax code are written: what
 * qnet-2 already has stays. The partner is written without
 * `updated_at` nor activity log, like the import; no partner commission rule exists
 * for these offers, so no offer-line commission moves. A second run changes nothing.
 */
final class QualificaLegacyCommercialPartnerSeeder extends Seeder
{
    public const string ENDPOINT = 'learner-commercial-partners';

    public const int PAGE_SIZE = 100;

    /** Legacy partner name => offer codes, from the first sheet of the file. */
    public const string DATA_FILE = __DIR__.'/assets/legacy-commercial-partners.json';

    /** Legacy partner name => legacy opportunity ids, the hand-written partner of every legacy learner (2026-12-15). */
    public const string LEGACY_NAMES_FILE = __DIR__.'/assets/legacy-opportunity-partners.json';

    private const int CHUNK = 500;

    /** @var array<string, int> */
    private array $totals = ['legacy' => 0, 'file' => 0, 'legacy_name' => 0, 'same' => 0, 'kept' => 0, 'missing' => 0, 'unassigned' => 0];

    /** @var array<string, int> */
    private array $warnings = [];

    public function __construct(
        private readonly ExternalApiClient $client,
        private readonly LegacyPartnerReferents $referents,
        private readonly LegacyLearnerCommissionWriter $commissions,
        private readonly LegacyLearnerTaxCodeWriter $taxCodes,
    ) {}

    public function run(): void
    {
        $actor = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', UserService::PRIVILEGED_ROLE))
            ->orderBy('id')
            ->first();

        if ($actor === null) {
            $this->command?->warn('Partner commerciali non allineati: nessun super-admin con cui creare i referenti.');

            return;
        }

        // Step 1: the learners' partner data from the legacy, read before any write
        $items = $this->legacyItems();

        DB::transaction(function () use ($items, $actor): void {
            // Step 2: the partner the legacy names, then the one in the collaborators' file
            $this->assignLegacyPartners($items, $actor);
            $this->assignFilePartners($actor);
            $this->assignLegacyNamePartners($actor);

            // Step 3: the commissions as the legacy has them
            $this->commissions->write($items, $this->warn(...));

            // Step 4: the learner's tax code on the registry card without one, the statement's link to the offer
            $this->taxCodes->write($items, $this->warn(...));
        });

        $this->report();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function legacyItems(): array
    {
        $items = [];
        $offset = 0;

        do {
            $payload = $this->client->get(self::ENDPOINT, ['offset' => $offset, 'limit' => self::PAGE_SIZE]);
            $page = array_values(array_filter((array) ($payload['items'] ?? []), is_array(...)));
            array_push($items, ...$page);
            $offset += self::PAGE_SIZE;
        } while ($page !== [] && $offset < (int) ($payload['pagination']['total'] ?? 0));

        return $items;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function assignLegacyPartners(array $items, User $actor): void
    {
        $items = array_values(array_filter($items, static fn (array $item): bool => isset($item['commercial_partner_user_id'])));
        $opportunities = $this->idsByOldId(Opportunity::class, array_column($items, 'opportunity_id'));
        $users = $this->idsByOldId(User::class, array_column($items, 'commercial_partner_user_id'));

        $opportunitiesByReferent = [];
        foreach ($items as $item) {
            $opportunityId = $opportunities[(int) $item['opportunity_id']] ?? null;
            $userId = $users[(int) $item['commercial_partner_user_id']] ?? null;

            if ($opportunityId === null || $userId === null) {
                $this->warn($opportunityId === null ? 'Opportunita\' legacy non migrata.' : 'Utente legacy non migrato.');

                continue;
            }

            $referentId = $this->referents->forUser($userId, $actor, $this->warn(...));

            if ($referentId !== null) {
                $opportunitiesByReferent[$referentId][] = $opportunityId;
            }
        }

        foreach ($opportunitiesByReferent as $referentId => $ids) {
            foreach (array_chunk(array_unique($ids), self::CHUNK) as $chunk) {
                $this->assign(Quote::query()->whereIn('opportunity_id', $chunk), $referentId, 'legacy');
            }
        }
    }

    private function assignFilePartners(User $actor): void
    {
        /** @var array<string, list<string>> $offers */
        $offers = json_decode((string) file_get_contents(self::DATA_FILE), true, flags: JSON_THROW_ON_ERROR);

        foreach ($offers as $name => $codes) {
            $referentId = $this->referents->forName((string) $name, $actor, $this->warn(...));

            foreach (array_chunk($codes, self::CHUNK) as $chunk) {
                if ($referentId === null) {
                    $this->totals['unassigned'] += Quote::query()->whereIn('code', $chunk)->whereNull('commercial_partner_id')->count();

                    continue;
                }

                $this->totals['missing'] += count($chunk) - Quote::query()->whereIn('code', $chunk)->count();
                $this->assign(Quote::query()->whereIn('code', $chunk), $referentId, 'file');
            }
        }
    }

    /**
     * The offers the file did not list (they had a reporter): the partner name the legacy
     * wrote on the learner, resolved through the catalogue only where an offer is still empty.
     */
    private function assignLegacyNamePartners(User $actor): void
    {
        /** @var array<string, list<int>> $names */
        $names = json_decode((string) file_get_contents(self::LEGACY_NAMES_FILE), true, flags: JSON_THROW_ON_ERROR);

        foreach ($names as $name => $oldIds) {
            foreach (array_chunk($oldIds, self::CHUNK) as $chunk) {
                $empty = Quote::query()->whereNull('commercial_partner_id')
                    ->whereIn('opportunity_id', Opportunity::query()->whereIn('old_id', $chunk)->select('id'));

                if (! (clone $empty)->exists()) {
                    continue;
                }

                $referentId = $this->referents->forName((string) $name, $actor, $this->warn(...));

                if ($referentId === null) {
                    $this->totals['unassigned'] += $empty->count();

                    continue;
                }

                $this->totals['legacy_name'] += $empty->toBase()->update(['commercial_partner_id' => $referentId]);
            }
        }
    }

    /**
     * The partner on the offers of the query still without one.
     *
     * @param  Builder<Quote>  $quotes
     */
    private function assign(Builder $quotes, int $referentId, string $source): void
    {
        $partners = (clone $quotes)->whereNotNull('commercial_partner_id')->toBase()->pluck('commercial_partner_id');
        $this->totals['same'] += $partners->filter(fn ($id): bool => (int) $id === $referentId)->count();
        $this->totals['kept'] += $partners->reject(fn ($id): bool => (int) $id === $referentId)->count();

        // toBase(): no `updated_at`, no model events, so no activity log entry.
        $this->totals[$source] += (clone $quotes)->whereNull('commercial_partner_id')->toBase()->update(['commercial_partner_id' => $referentId]);
    }

    /**
     * @param  class-string<Opportunity|User>  $model
     * @param  array<int, mixed>  $oldIds
     * @return array<int, int> old id => id
     */
    private function idsByOldId(string $model, array $oldIds): array
    {
        $oldIds = array_values(array_unique(array_filter(array_map(intval(...), $oldIds))));

        return $oldIds === [] ? [] : $model::query()->whereIn('old_id', $oldIds)->toBase()->pluck('id', 'old_id')
            ->mapWithKeys(static fn ($id, $oldId): array => [(int) $oldId => (int) $id])->all();
    }

    private function warn(string $message): void
    {
        $this->warnings[$message] = ($this->warnings[$message] ?? 0) + 1;
    }

    private function report(): void
    {
        $commissions = $this->commissions->totals();

        $this->command?->info(sprintf(
            'Partner commerciali: %d offerte dal G.A.3 legacy, %d dal file, %d dal nome scritto nel legacy, %d gia\' uguali, %d con un altro partner tenuto, %d offerte del file non trovate, %d senza referente, %d referenti creati.',
            $this->totals['legacy'], $this->totals['file'], $this->totals['legacy_name'], $this->totals['same'], $this->totals['kept'],
            $this->totals['missing'], $this->totals['unassigned'], $this->referents->createdCount(),
        ));
        $this->command?->info(sprintf('Provvigioni discenti: %d scritte, %d codici fiscali gia\' presenti in qnet-2.', $commissions['written'], $commissions['kept']));
        $this->command?->info(sprintf('Codice fiscale messo su %d anagrafiche di discenti che non lo avevano.', $this->taxCodes->writtenCount()));

        arsort($this->warnings);
        foreach ($this->warnings as $message => $count) {
            $this->command?->warn(sprintf('%5d x %s', $count, $message));
        }
    }
}
