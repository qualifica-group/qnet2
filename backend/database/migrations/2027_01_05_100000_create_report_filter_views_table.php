<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Saved filters of "Statistiche Gestione Richieste" (spec 0454): a named copy
 * of the report selection (categories, row mode, operators, sites), private
 * or shared like the tables' table_filter_views. Its own table because
 * table_filter_views is keyed on a TableRegistry domain and AG Grid columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_filter_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            // { category_keys, row_mode, operator_keys|null, site_keys|null }
            $table->json('filters');
            // 'private' | 'shared' — App\Enums\FilterViewVisibility.
            $table->string('visibility')->default('private');
            $table->timestamps();

            $table->unique(['user_id', 'name']);
            // The "other users' shared filters" half of the list query.
            $table->index('visibility');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_filter_views');
    }
};
