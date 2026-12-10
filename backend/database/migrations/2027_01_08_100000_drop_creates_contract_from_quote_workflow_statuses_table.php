<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 0457 withdrawn (user decision 2026-12-10): every positive close opens
 * the contract again, so the `creates_contract` flag goes away.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quote_workflow_statuses', function (Blueprint $table) {
            $table->dropColumn('creates_contract');
        });
    }

    public function down(): void
    {
        Schema::table('quote_workflow_statuses', function (Blueprint $table) {
            $table->boolean('creates_contract')->default(true)->after('requires_note');
        });
    }
};
