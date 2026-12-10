<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What a turn closed by a spending limit tells the person (spec 0458): the instant the limit resets and,
 * when a function's limit stopped it, the name of the function. Turns saved before keep both empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_turns', function (Blueprint $table) {
            $table->timestamp('limit_resets_at')->nullable()->after('error_code');
            $table->string('limit_function_name')->nullable()->after('limit_resets_at');
        });
    }

    public function down(): void
    {
        // The code before this one does not know the two newer codes: they go back to the limit that stopped the turn nearest to them
        DB::table('ai_turns')->where('error_code', 'limit_function')->update(['error_code' => 'limit_total']);
        DB::table('ai_turns')->where('error_code', 'limit_blocked')->update(['error_code' => 'limit_person']);

        Schema::table('ai_turns', function (Blueprint $table) {
            $table->dropColumn(['limit_resets_at', 'limit_function_name']);
        });
    }
};
