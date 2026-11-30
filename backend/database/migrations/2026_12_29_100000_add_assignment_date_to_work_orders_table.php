<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `work_orders.assignment_date` (spec 0438, D-1): the "Data di assegnazione",
 * a field of every commessa instead of the ISO flexible fields. The values
 * move from the flexible fields with QualificaWorkOrderAssignmentDateSeeder.
 */
return new class extends Migration
{
    private const string TABLE = 'work_orders';

    private const string INDEX = 'work_orders_assignment_date_index';

    public function up(): void
    {
        Schema::table(self::TABLE, function (Blueprint $table): void {
            $table->date('assignment_date')->nullable()->after('callback_date')->index(self::INDEX);
        });
    }

    public function down(): void
    {
        // The index goes first, in its own statement: SQLite refuses to drop a column an index still references.
        Schema::table(self::TABLE, function (Blueprint $table): void {
            $table->dropIndex(self::INDEX);
        });

        Schema::table(self::TABLE, function (Blueprint $table): void {
            $table->dropColumn('assignment_date');
        });
    }
};
