<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The spent amount is summed from the ledger from an instant on (spec 0458): the indexes cover the sums of
 * the company and of a person on `created_at`, so they read the index and not the rows. The sum of a
 * business function uses the index of its shares that exists already.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_cost_entries', function (Blueprint $table) {
            $table->index(['created_at', 'cost_usd']);
            $table->index(['user_id', 'created_at', 'cost_usd']);
        });
    }

    public function down(): void
    {
        Schema::table('ai_cost_entries', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at', 'cost_usd']);
            $table->dropIndex(['created_at', 'cost_usd']);
        });
    }
};
