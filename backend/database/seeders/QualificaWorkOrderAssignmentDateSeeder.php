<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Migrations\Realign\LegacyRealignClient;
use App\Models\WorkOrder;
use App\Services\WorkOrders\WorkOrderAssignmentDateAttributeMover;
use App\Support\PeopleChangeLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One-shot (spec 0438, user requests 2026-11-30), after the migrations:
 * `php artisan db:seed --class=QualificaWorkOrderAssignmentDateSeeder --force`.
 * The dates that were already in qnet-2 were moved by the migration
 * `2026_12_29_100100_move_assignment_date_attribute_to_work_orders`. Then:
 *
 * 1. a commessa with Responsabili and no date takes the one the automation
 *    would have written in qnet-2 (task 428419): the day of the last
 *    Responsabile added, read from the people log, or the day of creation
 *    for a commessa born in qnet-2 with its Responsabili (the creation logs
 *    no people). Before 2026-11-14 the rule did not exist, after it it wrote
 *    only on ISO commesse;
 * 2. every migrated commessa still without a date takes the legacy one
 *    (`assignment_date` of `migration/work-orders`, the real
 *    `orderisos.data_inizio_lavorazione`: the legacy must already send it
 *    without the "last technician" fallback, spec 0438 D-5);
 * 3. the four dates the legacy holds with an impossible year (typos, the year
 *    read from the commessa's title) are corrected, only while the wrong
 *    value is still there.
 *
 * A date already on the commessa is never changed. Writes through the query
 * builder: no activity entry, no notification, `updated_at` unchanged.
 * Needs the legacy migration API. Re-running it changes nothing.
 */
class QualificaWorkOrderAssignmentDateSeeder extends Seeder
{
    private const string SOURCE = 'work-orders';

    private const int LEGACY_TIMEOUT_SECONDS = 120;

    private const int CHUNK_SIZE = 500;

    /** Legacy id => [wrong date, corrected date]: COM-0500, COM-10987, COM-4474, COM-7216. */
    private const array YEAR_TYPOS = [
        500 => ['0024-10-14', '2024-10-14'],
        10987 => ['0025-03-24', '2025-03-24'],
        4474 => ['0204-11-04', '2024-11-04'],
        7216 => ['0206-05-07', '2026-05-07'],
    ];

    public function run(): void
    {
        // Step 1: the dates the automation would have written in qnet-2.
        $fromHistory = $this->recoverFromHistory();

        // Step 2: the dates only the legacy has.
        $fromLegacy = $this->recoverFromLegacy();

        // Step 3: the impossible years corrected.
        $corrected = $this->correctYearTypos();

        $this->command?->info("Date di assegnazione ricostruite dallo storico di qnet-2: {$fromHistory}. Recuperate dal legacy: {$fromLegacy}. Con anno sbagliato corrette: {$corrected}.");
    }

    private function recoverFromHistory(): int
    {
        $recovered = 0;

        DB::table('work_orders')
            ->whereNull('assignment_date')
            ->whereExists(static fn ($query) => $query->from('work_order_supervisor')->whereColumn('work_order_supervisor.work_order_id', 'work_orders.id'))
            ->select(['id', 'old_id', 'created_at'])
            ->chunkById(self::CHUNK_SIZE, function (Collection $rows) use (&$recovered): void {
                $logs = $this->supervisorLogs($rows->pluck('id')->all());

                foreach ($rows as $row) {
                    $date = $this->lastAssignmentDay($row, $logs->get($row->id, collect()));

                    if ($date !== null) {
                        $recovered += WorkOrderAssignmentDateAttributeMover::writeDate((int) $row->id, $date);
                    }
                }
            });

        return $recovered;
    }

    /**
     * The people-log entries that changed the Responsabili, oldest first, by commessa.
     *
     * @param  list<int>  $workOrderIds
     * @return Collection<int, Collection<int, array{at: string, before: list<int>, after: list<int>}>>
     */
    private function supervisorLogs(array $workOrderIds): Collection
    {
        return DB::table('activity_log')
            ->where('subject_type', (new WorkOrder)->getMorphClass())
            ->where('description', PeopleChangeLog::DESCRIPTION)
            ->whereIn('subject_id', $workOrderIds)
            ->orderBy('id')
            ->get(['subject_id', 'created_at', 'properties'])
            ->map(static function (object $log): ?array {
                $properties = json_decode((string) $log->properties, true);

                return is_array($properties['attributes']['supervisors'] ?? null) ? [
                    'work_order_id' => (int) $log->subject_id,
                    'at' => (string) $log->created_at,
                    'before' => (array) ($properties['old']['supervisors'] ?? []),
                    'after' => $properties['attributes']['supervisors'],
                ] : null;
            })
            ->filter()
            ->groupBy('work_order_id');
    }

    /**
     * The office day of the last time a Responsabile was added, null when qnet-2 never saw one added.
     *
     * @param  Collection<int, array{at: string, before: list<int>, after: list<int>}>  $logs
     */
    private function lastAssignmentDay(object $row, Collection $logs): ?string
    {
        $additions = $logs->filter(static fn (array $log): bool => array_diff($log['after'], $log['before']) !== [])->pluck('at');

        // Born in qnet-2 with its Responsabili: none logged yet, or the first change found some already there.
        $bornWithSupervisors = $row->old_id === null && ($logs->isEmpty() || $logs->first()['before'] !== []);
        $last = $additions->last() ?? ($bornWithSupervisors ? (string) $row->created_at : null);

        return $last === null
            ? null
            : Carbon::parse($last, 'UTC')->setTimezone(config('work-orders.assignment_date_timezone'))->toDateString();
    }

    private function recoverFromLegacy(): int
    {
        // A legacy page of 100 records is slower than one import page; the client reads the timeout when built.
        config(['migrations.timeout' => self::LEGACY_TIMEOUT_SECONDS]);
        $client = app(LegacyRealignClient::class);
        $recovered = 0;

        DB::table('work_orders')
            ->whereNull('assignment_date')
            ->whereNotNull('old_id')
            ->select(['id', 'old_id'])
            ->chunkById(LegacyRealignClient::MAX_IDS_PER_REQUEST, function (Collection $rows) use ($client, &$recovered): void {
                $ids = $rows->pluck('id', 'old_id');

                foreach ($client->records(self::SOURCE, $ids->keys()->map(strval(...))->all()) as $record) {
                    $id = $ids[(string) ($record['id'] ?? '')] ?? null;
                    $date = WorkOrderAssignmentDateAttributeMover::validDate($record['assignment_date'] ?? null);

                    if ($id !== null && $date !== null) {
                        $recovered += WorkOrderAssignmentDateAttributeMover::writeDate((int) $id, $date);
                    }
                }
            });

        return $recovered;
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
}
