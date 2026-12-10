<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The preferred provider of the main model and of every reserve becomes an ordered list (spec 0458): the one
 * already saved is the first of the new list; going back keeps the first one. Empty is "the fastest at the moment".
 */
return new class extends Migration
{
    private const array TABLES = ['ai_assistant_settings', 'ai_fallback_models'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->json('preferred_providers')->nullable();
            });

            foreach (DB::table($table)->whereNotNull('preferred_provider')->get(['id', 'preferred_provider']) as $row) {
                DB::table($table)->where('id', $row->id)->update(['preferred_providers' => json_encode([$row->preferred_provider])]);
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('preferred_provider');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->string('preferred_provider', 120)->nullable();
            });

            foreach (DB::table($table)->whereNotNull('preferred_providers')->get(['id', 'preferred_providers']) as $row) {
                $first = json_decode($row->preferred_providers, true)[0] ?? null;
                DB::table($table)->where('id', $row->id)->update(['preferred_provider' => $first]);
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('preferred_providers');
            });
        }
    }
};
