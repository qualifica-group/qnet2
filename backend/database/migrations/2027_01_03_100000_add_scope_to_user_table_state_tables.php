<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 0452: the saved column layout and the saved filters of a grid with
 * category tabs are kept per tab. `scope` names the tab ("category:12",
 * "root:3"); an empty string is the grid itself (the "Tutte" tab, and every
 * domain without tabs), so every row saved before this migration keeps
 * applying where it did.
 *
 * The new unique key is added BEFORE the old one is dropped: both start with
 * `user_id`, and MySQL refuses to drop the only index serving the foreign key.
 */
return new class extends Migration
{
    private const array TABLES = ['user_table_preferences', 'user_table_filters'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('scope', 40)->default('')->after('domain');
            });

            Schema::table($tableName, function (Blueprint $table) {
                $table->unique(['user_id', 'domain', 'scope']);
            });

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropUnique(['user_id', 'domain']);
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            // Only the grid-level rows fit the old one-per-domain key.
            DB::table($tableName)->where('scope', '!=', '')->delete();

            Schema::table($tableName, function (Blueprint $table) {
                $table->unique(['user_id', 'domain']);
            });

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropUnique(['user_id', 'domain', 'scope']);
                $table->dropColumn('scope');
            });
        }
    }
};
