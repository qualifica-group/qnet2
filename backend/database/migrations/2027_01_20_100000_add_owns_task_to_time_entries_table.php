<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 0462, D-1: a voce created from the segnatempo creates its own completed
 * Task, and `owns_task` marks the voce as that Task's source (the voce drives
 * the Task on update and delete). Server-owned, never client input. Existing
 * voci stay false (D-9).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->boolean('owns_task')->default(false)->after('task_id');
        });
    }

    public function down(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropColumn('owns_task');
        });
    }
};
