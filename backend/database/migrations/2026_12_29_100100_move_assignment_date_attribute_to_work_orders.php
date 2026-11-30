<?php

use App\Services\WorkOrders\WorkOrderAssignmentDateAttributeMover;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Spec 0438, D-7: the flexible "Data di assegnazione" moves onto
 * `work_orders.assignment_date` and the two flexible fields are deleted
 * (WorkOrderAssignmentDateAttributeMover). The dates only the legacy has are
 * recovered afterwards by QualificaWorkOrderAssignmentDateSeeder.
 *
 * down() puts every date back into the flexible values as
 * `data_inizio_lavorazione` and empties the column; the deleted fields, their
 * category assignments and layout placements are not rebuilt (re-import them
 * from the legacy, which no longer sends them, or create them by hand).
 */
return new class extends Migration
{
    private const string LEGACY_CODE = 'data_inizio_lavorazione';

    public function up(): void
    {
        DB::transaction(fn (): array => app(WorkOrderAssignmentDateAttributeMover::class)->handle());
    }

    public function down(): void
    {
        DB::table('work_orders')
            ->whereNotNull('assignment_date')
            ->select(['id', 'attribute_values', 'assignment_date'])
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    $values = json_decode((string) $row->attribute_values, true);
                    $values = is_array($values) ? $values : [];
                    $values[self::LEGACY_CODE] = substr((string) $row->assignment_date, 0, 10);

                    DB::table('work_orders')->where('id', $row->id)->update([
                        'attribute_values' => json_encode($values, JSON_UNESCAPED_UNICODE),
                        'assignment_date' => null,
                    ]);
                }
            });
    }
};
