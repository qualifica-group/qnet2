<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\MigrationStatus;
use App\Migrations\AbstractMigrationSource;
use App\Migrations\MigrationImportContext;
use App\Migrations\MigrationRegistry;
use App\Migrations\Realign\LegacyRealignClient;
use App\Models\MigrationRun;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Database\Seeder;

/**
 * One-shot of 2026-12-15: the GOL learners whose card (customer, "Richiesta corso di
 * formazione" opportunity and offer) the legacy created after the last import, so the
 * prospetto finds no registry with their tax code and shows them without partner nor
 * reporter. `php artisan db:seed --class=QualificaLegacyLearnerOpportunitySeeder --force`
 *
 * assets/legacy-learner-opportunities.json lists, per source, the legacy ids of the
 * learner opportunities missing on qnet-2 (with a learner card in the legacy), their
 * customers and their offers. They are read from the legacy by `only_ids` and go
 * through the migration sources' own per-row import, each source in a migration run:
 * a record already on qnet-2 is skipped, so a second run creates nothing. Then the
 * commercial partner and reporter seeders give the new offers what the legacy wrote.
 */
final class QualificaLegacyLearnerOpportunitySeeder extends Seeder
{
    public const string DATA_FILE = __DIR__.'/assets/legacy-learner-opportunities.json';

    /** Parents first: an opportunity needs its registry, an offer its opportunity. */
    public const array SOURCES = ['registries', 'opportunities', 'quotes'];

    public function __construct(
        private readonly MigrationRegistry $registry,
        private readonly LegacyRealignClient $legacy,
    ) {}

    public function run(): void
    {
        $actor = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', UserService::PRIVILEGED_ROLE))
            ->orderBy('id')
            ->first();

        if ($actor === null) {
            $this->command?->warn('Discenti non importati: nessun super-admin con cui eseguire la migrazione.');

            return;
        }

        /** @var array<string, list<int>> $ids */
        $ids = json_decode((string) file_get_contents(self::DATA_FILE), true, flags: JSON_THROW_ON_ERROR);

        // Step 1: each source in dependency order, only the listed legacy records
        foreach (self::SOURCES as $source) {
            $run = $this->import($source, $ids[$source], $actor);
            $this->command?->info(sprintf(
                '%s: %d letti dal legacy su %d, %d creati, %d gia\' presenti, %d falliti.',
                $source, $run->total_rows, count($ids[$source]), $run->created_rows, $run->skipped_rows, $run->failed_rows,
            ));

            foreach (collect($run->report)->where('level', 'error') as $entry) {
                $this->command?->warn("  {$source} #{$entry['old_id']}: {$entry['message']}");
            }
        }

        // Step 2: partner, commissions and reporter of the new offers
        $this->call([QualificaLegacyCommercialPartnerSeeder::class, QualificaLegacyReporterSeeder::class]);
    }

    /**
     * @param  list<int>  $legacyIds
     */
    private function import(string $source, array $legacyIds, User $actor): MigrationRun
    {
        $definition = $this->registry->resolve($source);
        assert($definition instanceof AbstractMigrationSource);

        $run = MigrationRun::query()->create([
            'source' => $source, 'user_id' => $actor->id, 'status' => MigrationStatus::Processing,
            'total_rows' => 0, 'created_rows' => 0, 'skipped_rows' => 0, 'updated_rows' => 0, 'failed_rows' => 0,
            'report' => null, 'updated_since' => null, 'update_existing' => false,
        ]);

        try {
            foreach (array_chunk($legacyIds, LegacyRealignClient::MAX_IDS_PER_REQUEST) as $chunk) {
                $records = $this->legacy->records($definition->endpoint(), array_map('strval', $chunk));
                $definition->importRecords(new MigrationImportContext(run: $run, actor: $actor), $records);
            }
        } catch (\Throwable $exception) {
            $run->update(['status' => MigrationStatus::Failed]);

            throw $exception;
        }

        $run->update(['status' => MigrationStatus::Completed]);

        return $run->fresh();
    }
}
