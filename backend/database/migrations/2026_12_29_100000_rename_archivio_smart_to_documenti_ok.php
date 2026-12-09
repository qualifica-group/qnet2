<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The external platform is now called DocumentiOk: its two tables, the morph
 * alias of the connection and the activity log name (= table name, see
 * LogsModelActivity) follow the new name, so the history of the connection
 * stays readable.
 */
return new class extends Migration
{
    private const TABLES = [
        'archivio_smart_settings' => 'documenti_ok_settings',
        'archivio_smart_webhook_events' => 'documenti_ok_webhook_events',
    ];

    private const MORPH_ALIASES = ['archivio_smart_setting' => 'documenti_ok_setting'];

    public function up(): void
    {
        $this->rename(self::TABLES, self::MORPH_ALIASES);
    }

    public function down(): void
    {
        $this->rename(array_flip(self::TABLES), array_flip(self::MORPH_ALIASES));
    }

    /**
     * @param  array<string, string>  $tables
     * @param  array<string, string>  $aliases
     */
    private function rename(array $tables, array $aliases): void
    {
        foreach ($tables as $from => $to) {
            Schema::rename($from, $to);
            DB::table('activity_log')->where('log_name', $from)->update(['log_name' => $to]);
        }

        foreach ($aliases as $from => $to) {
            DB::table('activity_log')->where('subject_type', $from)->update(['subject_type' => $to]);
        }
    }
};
