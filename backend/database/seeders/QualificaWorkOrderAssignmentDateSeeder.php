<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Migrations\Realign\LegacyRealignClient;
use App\Services\WorkOrders\WorkOrderAssignmentDateAttributeMover;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One-shot (spec 0438, user request 2026-11-30), after the migrations:
 * `php artisan db:seed --class=QualificaWorkOrderAssignmentDateSeeder --force`.
 *
 * Every migrated commessa still without "Data di assegnazione" takes the
 * legacy one (`assignment_date` of `migration/work-orders`, the real
 * `orderisos.data_inizio_lavorazione`: the legacy must already send it
 * without the "last technician" fallback, spec 0438 D-5). The dates that were
 * already in qnet-2 were moved by the migration
 * `2026_12_29_100100_move_assignment_date_attribute_to_work_orders`.
 *
 * Then the four dates the legacy holds with an impossible year (typos, the
 * year read from the commessa's title, user decision 2026-11-30) are
 * corrected, only while the wrong value is still there.
 *
 * A date already on the commessa is never changed. Writes through the query
 * builder: no activity entry, no notification, `updated_at` unchanged.
 * Needs the legacy migration API. Re-running it changes nothing.
 */
class QualificaWorkOrderAssignmentDateSeeder extends Seeder
{
    private const string SOURCE = 'work-orders';

    private const int LEGACY_TIMEOUT_SECONDS = 120;

    /** Legacy id => [wrong date, corrected date]: COM-0500, COM-10987, COM-4474, COM-7216. */
    private const array YEAR_TYPOS = [
        500 => ['0024-10-14', '2024-10-14'],
        10987 => ['0025-03-24', '2025-03-24'],
        4474 => ['0204-11-04', '2024-11-04'],
        7216 => ['0206-05-07', '2026-05-07'],
    ];

    public function run(): void
    {
        // Step 1: a legacy page of 100 records is slower than one import page; the client reads the timeout when built.
        config(['migrations.timeout' => self::LEGACY_TIMEOUT_SECONDS]);
        $client = app(LegacyRealignClient::class);
        $recovered = 0;

        // Step 2: the migrated commesse without a date, a legacy page per chunk.
        DB::table('work_orders')
            ->whereNull('assignment_date')
            ->whereNotNull('old_id')
            ->select(['id', 'old_id'])
            ->chunkById(LegacyRealignClient::MAX_IDS_PER_REQUEST, function (Collection $rows) use ($client, &$recovered): void {
                $recovered += $this->recover($client, $rows->pluck('id', 'old_id'));
            });

        // Step 3: the impossible years corrected.
        $corrected = $this->correctYearTypos();

        $this->command?->info("Date di assegnazione recuperate dal legacy: {$recovered}. Date con anno sbagliato corrette: {$corrected}.");
    }

    private function correctYearTypos(): int
    {
        $corrected = 0;

        foreach (self::YEAR_TYPOS as $legacyId => [$wrong, $right]) {
            $corrected += DB::table('work_orders')
                ->where('old_id', $legacyId)
                ->where('assignment_date', $wrong)
                ->update(['assignment_date' => $right]);
        }

        return $corrected;
    }

    /**
     * @param  Collection<int|string, int>  $ids  commessa id by legacy id
     */
    private function recover(LegacyRealignClient $client, Collection $ids): int
    {
        $recovered = 0;

        foreach ($client->records(self::SOURCE, $ids->keys()->map(strval(...))->all()) as $record) {
            $id = $ids[(string) ($record['id'] ?? '')] ?? null;
            $date = WorkOrderAssignmentDateAttributeMover::validDate($record['assignment_date'] ?? null);

            if ($id !== null && $date !== null) {
                $recovered += WorkOrderAssignmentDateAttributeMover::writeDate((int) $id, $date);
            }
        }

        return $recovered;
    }
}
