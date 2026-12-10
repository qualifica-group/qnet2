<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The table was single-row (spec 0456); an existing row is the Italian one.
    public function up(): void
    {
        Schema::table('ai_empty_screen_settings', function (Blueprint $table) {
            $table->string('locale', 5)->default('it')->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('ai_empty_screen_settings', function (Blueprint $table) {
            $table->dropUnique(['locale']);
            $table->dropColumn('locale');
        });
    }
};
