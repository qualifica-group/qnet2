<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
        Schema::table('ai_turns', function (Blueprint $table) {
            $table->dropColumn(['limit_resets_at', 'limit_function_name']);
        });
    }
};
