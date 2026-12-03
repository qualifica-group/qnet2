<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 0450: the items the last full refresh kept although no longer in the
 * checklist, because the customer already uploaded files on them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_requests', function (Blueprint $table) {
            $table->json('rules_kept_item_ids')->nullable()->after('rules_updated_item_ids');
        });
    }

    public function down(): void
    {
        Schema::table('document_requests', function (Blueprint $table) {
            $table->dropColumn('rules_kept_item_ids');
        });
    }
};
