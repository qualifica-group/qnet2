<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One-shot (spec 0463, user request 2026-12-16), after
 * QualificaCompanySiteLegacyDataSeeder:
 * `php artisan db:seed --class=QualificaSiteResponsibleAutomationsSeeder --force`.
 *
 * Where the Responsabile amministrativo of a site is the deactivated account
 * of the accounting mailbox ([OLD] Pasquale Persico), Bernadetta Romano takes
 * over (D-4). Matched by email; a missing user leaves the sites as they are.
 *
 * Written through the query builder (no activity entry). Re-running it changes nothing.
 */
class QualificaSiteResponsibleAutomationsSeeder extends Seeder
{
    private const string PREVIOUS_MANAGER_EMAIL = 'contabilita@qualificagroup.it';

    private const string NEW_MANAGER_EMAIL = 'bernadetta.romano@qualificagroup.com';

    private const string MANAGER_COLUMN = 'accounting_manager_id';

    public function run(): void
    {
        $previous = User::query()->where('email', self::PREVIOUS_MANAGER_EMAIL)->where('is_active', false)->value('id');
        $next = User::query()->where('email', self::NEW_MANAGER_EMAIL)->where('is_active', true)->value('id');

        $sites = $previous === null || $next === null
            ? 0
            : DB::table('company_sites')->where(self::MANAGER_COLUMN, $previous)->update([self::MANAGER_COLUMN => $next]);

        $this->command?->info("Sedi passate a Bernadetta Romano: {$sites}.");
    }
}
