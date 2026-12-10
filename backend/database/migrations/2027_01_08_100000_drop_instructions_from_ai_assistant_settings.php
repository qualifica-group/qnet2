<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The instructions live in `ai_instruction_sections` (ADR 0029): the single text of the settings row, read
 * by the data migration `seed_ai_instruction_sections_from_settings_row`, is not used any more.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_assistant_settings', function (Blueprint $table): void {
            $table->dropColumn('instructions');
        });
    }

    public function down(): void
    {
        Schema::table('ai_assistant_settings', function (Blueprint $table): void {
            $table->text('instructions')->default('');
        });
    }
};
