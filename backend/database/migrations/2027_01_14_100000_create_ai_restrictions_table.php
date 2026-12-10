<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Restrictions of the AI (spec 0457, D-3): one row for each role or person, empty at the start. `null` is
 * "no setting"; on a role only `true` and `null` are written, on a person also `false` (allowed).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_restrictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->nullable()->unique()->constrained('roles')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('read_forbidden')->nullable();
            $table->boolean('create_forbidden')->nullable();
            $table->boolean('update_forbidden')->nullable();
            $table->boolean('delete_forbidden')->nullable();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_restrictions');
    }
};
