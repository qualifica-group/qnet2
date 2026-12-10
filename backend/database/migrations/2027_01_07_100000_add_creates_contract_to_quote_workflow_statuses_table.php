<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 0457: whether moving an offer into a positive-close (`closed_won`)
 * working status opens its contract. True = the behaviour until now; the
 * flag is read only on `closed_won` rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quote_workflow_statuses', function (Blueprint $table) {
            $table->boolean('creates_contract')->default(true)->after('requires_note');
        });
    }

    public function down(): void
    {
        Schema::table('quote_workflow_statuses', function (Blueprint $table) {
            $table->dropColumn('creates_contract');
        });
    }
};
