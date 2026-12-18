<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 0460, D-7/D-8: the task category on a voce. With `task_id` set the
 * server imposes the Task's own category (`TimeEntryLinkResolver`) and keeps
 * it aligned (`TaskTimeEntryLinkRealigner`); a free voce may pick one.
 * `nullOnDelete`: deleting a category only clears it on the voci (the delete
 * guard stays on the Tasks).
 *
 * One-off catch-up: the voci already linked to a Task take its current
 * category; the free voci stay without one. Data-only part, not reversed by
 * `down()`, which drops the column.
 */
return new class extends Migration
{
    private const int CHUNK = 500;

    public function up(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->foreignId('task_category_id')
                ->nullable()
                ->after('task_type_id')
                ->constrained('task_categories')
                ->nullOnDelete();
        });

        $this->backfillFromTasks();
    }

    public function down(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('task_category_id');
        });
    }

    private function backfillFromTasks(): void
    {
        DB::table('tasks')
            ->whereNotNull('task_category_id')
            ->whereIn('id', DB::table('time_entries')->whereNotNull('task_id')->select('task_id'))
            ->orderBy('id')
            ->select('id', 'task_category_id')
            ->chunkById(self::CHUNK, function ($tasks): void {
                foreach ($tasks as $task) {
                    DB::table('time_entries')
                        ->where('task_id', $task->id)
                        ->update(['task_category_id' => $task->task_category_id]);
                }
            });
    }
};
