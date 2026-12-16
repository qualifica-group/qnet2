<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Migrations\Support\ExternalApiClient;
use App\Migrations\Support\LegacyCompanySiteAssets;
use App\Migrations\Support\LegacyCompanySiteSettings;
use App\Models\CompanySite;
use App\Models\CustomFieldValue;
use App\Services\BankService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One-shot (spec 0462, user request 2026-12-16), after the migrations:
 * `php artisan db:seed --class=QualificaCompanySiteLegacyDataSeeder --force`.
 * Needs the legacy migration API.
 *
 * The company sites were imported with the legacy ids written as they came:
 * a responsible pointed at another qnet-2 user, payments, VAT rates,
 * categories and payment statuses were bare numbers. For every migrated site,
 * from the legacy `migration/company-sites`:
 *
 * 1. the six responsibles go to the native columns (an empty column only),
 *    with the qnet-2 user of the legacy one; a value chosen in qnet-2 is kept;
 * 2. the custom fields take their qnet-2 shape (LegacyCompanySiteSettings);
 * 3. the banks and the logo, when the site has none;
 * 4. the legacy default site, when no qnet-2 site is the default;
 * 5. the sites template is applied: new types, the superseded fields dropped
 *    with their values (they were read in step 1).
 *
 * Responsibles and default site are written through the query builder (no
 * activity entry); nothing sends a notification. Re-running it changes nothing.
 */
class QualificaCompanySiteLegacyDataSeeder extends Seeder
{
    private const string ENDPOINT = 'company-sites';

    private const string ENTITY_TYPE = 'company-sites';

    private const int PAGE_SIZE = 100;

    /** @var array<string, int> */
    private array $counts = ['sites' => 0, 'responsibles' => 0, 'banks' => 0, 'logos' => 0];

    /** @var list<string> */
    private array $warnings = [];

    public function __construct(
        private readonly ExternalApiClient $client,
        private readonly LegacyCompanySiteSettings $settings,
        private readonly LegacyCompanySiteAssets $assets,
        private readonly BankService $banks,
    ) {}

    public function run(): void
    {
        // Step 1: the legacy records, by legacy id.
        $records = $this->legacyRecords();

        // Step 2: every migrated site, each in its own transaction.
        CompanySite::query()->whereNotNull('old_id')->with('customFieldValueRow')->get()
            ->each(function (CompanySite $site) use ($records): void {
                $record = $records[(int) $site->old_id] ?? null;

                if ($record !== null) {
                    DB::transaction(fn () => $this->realign($site, $record));
                }
            });

        // Step 3: the default site, then the template (it drops the fields read above).
        $default = $this->applyDefault($records);
        app(QualificaTemplateSeeder::class)->applyTemplate(self::ENTITY_TYPE);

        $this->report($default);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function legacyRecords(): array
    {
        $records = [];
        $offset = 0;

        do {
            $page = $this->client->get(self::ENDPOINT, ['offset' => $offset, 'limit' => self::PAGE_SIZE]);
            $items = array_values(array_filter((array) ($page['items'] ?? []), is_array(...)));

            foreach ($items as $item) {
                $records[(int) $item['id']] = $item;
            }

            $offset += self::PAGE_SIZE;
        } while (count($items) === self::PAGE_SIZE);

        return $records;
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function realign(CompanySite $site, array $record): void
    {
        $warnings = [];
        $stored = (array) ($site->customFieldValueRow?->values ?? []);

        // Step 1: the responsibles, on the empty native columns.
        $current = $site->only(array_keys(LegacyCompanySiteSettings::RESPONSIBLES));
        $responsibles = $this->settings->responsibles($record, $stored, $current, $warnings);

        if ($responsibles !== []) {
            DB::table('company_sites')->where('id', $site->id)->update($responsibles);
            $this->counts['responsibles'] += count($responsibles);
        }

        // Step 2: the custom fields in their qnet-2 shape.
        $values = $this->settings->customFieldValues($record, $stored, $warnings);

        if ($values !== $stored) {
            CustomFieldValue::query()->updateOrCreate(
                ['entity_type' => self::ENTITY_TYPE, 'entity_id' => $site->id],
                ['values' => $values],
            );
        }

        // Step 3: banks and logo, only on a site that has none.
        $this->importBanks($site, $record);
        $this->counts['logos'] += (int) $this->assets->importLogo($site, $record, $warnings);

        $this->counts['sites']++;

        foreach ($warnings as $warning) {
            $this->warnings[] = "{$site->name} (legacy {$site->old_id}): {$warning}";
        }
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function importBanks(CompanySite $site, array $record): void
    {
        $banks = $this->assets->banks($record);

        if ($banks === [] || $site->banks()->exists()) {
            return;
        }

        $this->banks->sync($site, $banks);
        $this->counts['banks'] += count($banks);
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     */
    private function applyDefault(array $records): ?string
    {
        if (CompanySite::query()->where('is_default', true)->exists()) {
            return null;
        }

        $legacyId = collect($records)->first(static fn (array $record): bool => ($record['is_default'] ?? false) === true)['id'] ?? null;
        $site = $legacyId === null ? null : CompanySite::query()->where('old_id', $legacyId)->first();

        if ($site === null) {
            return null;
        }

        // Through the query builder like the responsibles: no activity entry. No other site is the default.
        DB::table('company_sites')->where('id', $site->id)->update(['is_default' => true]);

        return $site->name;
    }

    private function report(?string $default): void
    {
        $this->command?->info(sprintf(
            'Sedi riallineate: %d. Responsabili scritti: %d. Banche create: %d. Loghi importati: %d. Sede predefinita: %s.',
            $this->counts['sites'],
            $this->counts['responsibles'],
            $this->counts['banks'],
            $this->counts['logos'],
            $default ?? 'invariata',
        ));

        foreach ($this->warnings as $warning) {
            $this->command?->warn($warning);
        }
    }
}
