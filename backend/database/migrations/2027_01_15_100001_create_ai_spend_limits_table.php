<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spend limits of a business function or of a person (spec 0458): one row per subject, empty at the start.
 * `null` is "no limit"; `member_amount_usd` (the limit of each person of a function) only exists on a
 * function. The row falls with its function or person.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_spend_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_function_id')->nullable()->unique()->constrained('business_functions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->cascadeOnDelete();
            $table->decimal('amount_usd', 12, 2)->nullable();
            $table->decimal('member_amount_usd', 12, 2)->nullable();
            $table->timestamp('reset_at')->nullable();
            $table->foreignId('reset_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_spend_limits');
    }
};
