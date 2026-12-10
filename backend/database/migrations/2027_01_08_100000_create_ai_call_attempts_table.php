<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Attempts register of the chain of fallbacks (spec 0456, ADR 0031): one row per model called, answered
 * or not, so a failed attempt that cost nothing still leaves a trace. Like the cost ledger it keeps plain
 * ids with no foreign key: deleting a conversation or a person never touches it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_call_attempts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('conversation_id')->nullable();
            $table->string('model_id', 120);
            // answered | outage | key_rejected | bad_request
            $table->string('outcome', 16);
            $table->unsignedInteger('duration_ms');
            $table->date('incurred_on');
            $table->timestamps();

            $table->index('incurred_on');
            $table->index(['user_id', 'incurred_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_call_attempts');
    }
};
