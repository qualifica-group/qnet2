<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 0459, D-1: one row per change of a commessa's working phase
 * (`work_orders.work_phase`), with its moment, author and origin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_order_phase_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained()->cascadeOnDelete();
            $table->string('from_phase', 20)->nullable();
            $table->string('to_phase', 20);
            $table->dateTime('changed_at');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('origin', 20);
            $table->string('source_key', 64)->nullable()->unique();
            $table->timestamps();

            $table->index(['work_order_id', 'changed_at']);
            $table->index(['to_phase', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_phase_changes');
    }
};
