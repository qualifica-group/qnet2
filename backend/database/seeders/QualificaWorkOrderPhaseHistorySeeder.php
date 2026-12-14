<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\MigrationStatus;
use App\Migrations\Realign\LegacyRealignClient;
use App\Models\MigrationRun;
use App\Services\WorkOrders\PhaseRecovery\LegacyPhaseChangeImporter;
use App\Services\WorkOrders\PhaseRecovery\WorkOrderPhaseRecovery;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One-shot (spec 0459, user request 2026-12-14), after the migrations, in every environment:
 * `php artisan db:seed --class=QualificaWorkOrderPhaseHistorySeeder --force`.
 * Fills the "Storico stati" of the commesse with the changes that happened before the live
 * recording started:
 *
 * 1. the changes made in the legacy, sent ready by `migration/work-order-phase-changes`
 *    (LegacyPhaseChangeImporter, D-8/D-10): the legacy history, then its date fields, never
 *    an invented date; dropped from the end of the last work-order migration on (it never
 *    reached qnet-2) and from the commessa's first qnet-2 activity on;
 * 2. the changes made in qnet-2, rebuilt from its activity log (WorkOrderPhaseRecovery, D-7),
 *    each migrated commessa resuming from the last phase step 1 gave it. Hence the order.
 *
 * Every row is keyed on its source: re-running it writes nothing new. Needs the legacy
 * migration API. No activity entry, no notification.
 */
class QualificaWorkOrderPhaseHistorySeeder extends Seeder
{
    private const string ENDPOINT = 'work-order-phase-changes';

    private const string MIGRATION_SOURCE = 'work-orders';

    private const int LEGACY_TIMEOUT_SECONDS = 120;

    public function run(WorkOrderPhaseRecovery $recovery, LegacyPhaseChangeImporter $importer): void
    {
        // Step 1: the legacy history
        [$written, $warnings] = $this->importLegacy($importer);
        $this->command?->info("Storico vecchio QNet: {$written} righe nuove.");

        // Step 2: the qnet-2 history, from where the legacy left each commessa
        $recovered = $recovery->handle();
        $this->command?->info(sprintf(
            'Storico QNet 2: %d cambi su %d commesse (prima del %s), %d nuovi.',
            $recovered['rows'],
            $recovered['work_orders'],
            $recovered['until']->toDateTimeString(),
            $recovered['written'],
        ));

        // Step 3: what the legacy could not date
        if ($warnings !== []) {
            $this->command?->warn(count($warnings).' passaggi senza data o non validi:');
            $this->command?->table(['Avviso'], array_map(static fn (string $warning): array => [$warning], $warnings));
        }
    }

    /**
     * @return array{0: int, 1: list<string>}
     */
    private function importLegacy(LegacyPhaseChangeImporter $importer): array
    {
        // A legacy page of 100 orders is slower than an import page; the client reads the timeout when built.
        config(['migrations.timeout' => self::LEGACY_TIMEOUT_SECONDS]);
        $client = app(LegacyRealignClient::class);
        $migratedUntil = $this->lastWorkOrderMigration();
        $written = 0;
        $warnings = [];

        DB::table('work_orders')
            ->whereNotNull('old_id')
            ->select(['id', 'old_id'])
            ->chunkById(LegacyRealignClient::MAX_IDS_PER_REQUEST, function (Collection $rows) use ($client, $importer, $migratedUntil, &$written, &$warnings): void {
                $ids = $rows->pluck('id', 'old_id');

                foreach ($client->records(self::ENDPOINT, $ids->keys()->map(strval(...))->all()) as $record) {
                    $id = $ids[(string) ($record['id'] ?? '')] ?? null;

                    if ($id === null) {
                        continue;
                    }

                    $result = $importer->import((int) $id, $record, $migratedUntil);
                    $written += $result['written'];
                    array_push($warnings, ...$result['warnings']);
                }
            });

        return [$written, $warnings];
    }

    /** The end of the last completed work-order migration: what the legacy changed afterwards never reached qnet-2. */
    private function lastWorkOrderMigration(): ?CarbonImmutable
    {
        $end = MigrationRun::query()
            ->where('source', self::MIGRATION_SOURCE)
            ->where('status', MigrationStatus::Completed->value)
            ->max('updated_at');

        return $end === null ? null : CarbonImmutable::parse($end);
    }
}
