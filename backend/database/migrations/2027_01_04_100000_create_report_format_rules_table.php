<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 0453: the conditional formatting rules of "Statistiche Gestione
 * Richieste", in priority order (`position`, the first matching rule wins).
 * `category_keys` holds report branch keys; empty = every category.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_format_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('position');
            $table->string('column_key', 64);
            $table->string('operator', 16);
            $table->unsignedInteger('value');
            $table->unsignedInteger('value_to')->nullable();
            $table->string('color', 16);
            $table->json('category_keys');
            $table->timestamps();

            $table->index('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_format_rules');
    }
};
