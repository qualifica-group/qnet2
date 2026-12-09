<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Spec 0452: nested document groups (up to 4 levels). `parent_id` null = first level;
| deleting a group deletes its branch. Existing groups stay first level.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_checklist_sections', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('document_checklist_id')
                ->constrained('document_checklist_sections', indexName: 'dc_sections_parent_fk')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('document_checklist_sections', function (Blueprint $table) {
            // SQLite cannot drop a foreign key by name, only by column (table rebuild).
            $table->dropForeign(Schema::getConnection()->getDriverName() === 'sqlite' ? ['parent_id'] : 'dc_sections_parent_fk');
            $table->dropColumn('parent_id');
        });
    }
};
