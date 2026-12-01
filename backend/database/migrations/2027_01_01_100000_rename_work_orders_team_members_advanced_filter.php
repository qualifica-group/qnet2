<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Commesse page drops the "Utenti" advanced filter (`team_members`,
 * Responsabile or Partecipante) for "Responsabili" (`supervisors`, the
 * Responsabile alone): user request 2026-12-01.
 *
 * Persisted state is replayed verbatim on the next `POST /rows` (saved filter
 * views are not allow-listed on read), so a view still holding `team_members`
 * would 422 the grid for its owner. The picked users move to `supervisors`:
 * a view saved "on my name" keeps showing the commesse its owner is
 * responsible for, which is what the filter is now meant to answer.
 */
return new class extends Migration
{
    private const string DOMAIN = 'work-orders';

    private const string OLD_NAME = 'team_members';

    private const string NEW_NAME = 'supervisors';

    public function up(): void
    {
        $this->renameFilter(self::OLD_NAME, self::NEW_NAME);
    }

    public function down(): void
    {
        $this->renameFilter(self::NEW_NAME, self::OLD_NAME);
    }

    private function renameFilter(string $from, string $to): void
    {
        foreach (['user_table_filters', 'table_filter_views'] as $table) {
            DB::table($table)
                ->where('domain', self::DOMAIN)
                ->whereNotNull('advanced_filters')
                ->orderBy('id')
                ->each(function (object $row) use ($table, $from, $to): void {
                    $filters = json_decode((string) $row->advanced_filters, true);

                    if (! is_array($filters) || ! array_key_exists($from, $filters)) {
                        return;
                    }

                    $filters[$to] = $filters[$from];
                    unset($filters[$from]);

                    DB::table($table)->where('id', $row->id)->update([
                        'advanced_filters' => json_encode($filters),
                    ]);
                });
        }
    }
};
