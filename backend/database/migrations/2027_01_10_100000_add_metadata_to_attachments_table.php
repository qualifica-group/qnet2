<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-file data a module keeps next to its attachment. The AI assistant saves, for a spreadsheet, the text
 * table the model reads and whether the sheet was cut at the maximum rows (spec 0456, ticket 20).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            $table->json('metadata')->nullable()->after('size');
        });
    }

    public function down(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            $table->dropColumn('metadata');
        });
    }
};
