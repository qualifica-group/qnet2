<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 0465: every data export is an ExportRun listed in "I miei export". The name shown in the list, how it ran
 * (inside the request or on the exports queue), the user's locale, why it failed and when it was completed and
 * first downloaded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('export_runs', function (Blueprint $table) {
            $table->string('label')->nullable()->after('resource');
            $table->string('mode', 10)->default('async')->after('status');
            $table->string('locale', 10)->nullable()->after('mode');
            $table->text('error_message')->nullable()->after('row_count');
            $table->timestamp('completed_at')->nullable()->after('error_message');
            $table->timestamp('downloaded_at')->nullable()->after('completed_at');
            $table->index(['user_id', 'created_at']);
        });

        // The runs written before this spec are listed under their file name.
        DB::table('export_runs')->whereNull('label')->update(['label' => DB::raw('original_filename')]);
        DB::table('export_runs')->where('status', 'completed')->whereNull('completed_at')->update(['completed_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('export_runs', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropColumn(['label', 'mode', 'locale', 'error_message', 'completed_at', 'downloaded_at']);
        });
    }
};
