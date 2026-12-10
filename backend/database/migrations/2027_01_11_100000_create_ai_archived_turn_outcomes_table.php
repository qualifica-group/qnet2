<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Outcome (day, status, error code) of the turns of a deleted conversation. The turns go with
 * the conversation; the cost ledger stays, so the request counts of the cost report must stay too.
 * No foreign key and no content: only what the report counts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_archived_turn_outcomes', function (Blueprint $table): void {
            $table->id();
            $table->date('day');
            $table->string('status', 32);
            $table->string('error_code', 32)->nullable();

            $table->index('day');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_archived_turn_outcomes');
    }
};
