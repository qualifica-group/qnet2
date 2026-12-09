<?php

use App\Migrations\Support\CostProductCatalogue;
use App\Models\Product;
use App\Models\QuoteLine;
use App\Models\WorkOrder;
use App\Models\WorkOrderCost;
use Database\Seeders\LegacyOrphanWorkOrderCostsCleanupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->migratedWorkOrder = WorkOrder::factory()->create(['old_id' => 15077]);
    $this->legacyProduct = Product::factory()->costOnly()->create(['old_source' => CostProductCatalogue::EXPENSE_REPORTS, 'old_id' => 5]);

    // The import writes its costs without activity log.
    $this->imported = fn (array $attributes = []): WorkOrderCost => activity()->withoutLogs(
        fn (): WorkOrderCost => WorkOrderCost::factory()->create([
            'work_order_id' => $this->migratedWorkOrder->id,
            'product_id' => $this->legacyProduct->id,
            ...$attributes,
        ]),
    );
});

it('deletes the unattributed legacy costs the import wrote on a migrated work order', function () {
    $orphan = ($this->imported)();
    $employeeOrphan = ($this->imported)([
        'product_id' => Product::factory()->costOnly()->create(['old_source' => CostProductCatalogue::EMPLOYEE_LEVELS, 'old_id' => 3])->id,
    ]);

    $this->seed(LegacyOrphanWorkOrderCostsCleanupSeeder::class);

    expect(WorkOrderCost::query()->whereKey([$orphan->id, $employeeOrphan->id])->exists())->toBeFalse()
        ->and(Activity::query()->where('subject_type', $orphan->getMorphClass())->where('event', 'deleted')->count())->toBe(2);
});

it('keeps the costs on a line, entered by a user, on a non-migrated work order or on a non-legacy product', function () {
    $onLine = ($this->imported)(['quote_line_id' => QuoteLine::factory()->create()->id]);
    $byUser = WorkOrderCost::factory()->create([
        'work_order_id' => $this->migratedWorkOrder->id,
        'product_id' => $this->legacyProduct->id,
    ]);
    $notMigrated = activity()->withoutLogs(fn (): WorkOrderCost => WorkOrderCost::factory()->create([
        'work_order_id' => WorkOrder::factory()->create()->id,
        'product_id' => $this->legacyProduct->id,
    ]));
    $newProduct = ($this->imported)(['product_id' => Product::factory()->costOnly()->create()->id]);

    $this->seed(LegacyOrphanWorkOrderCostsCleanupSeeder::class);

    expect(WorkOrderCost::query()->whereKey([$onLine->id, $byUser->id, $notMigrated->id, $newProduct->id])->count())->toBe(4);
});

it('changes nothing on a re-run', function () {
    ($this->imported)();
    $this->seed(LegacyOrphanWorkOrderCostsCleanupSeeder::class);
    $activities = Activity::query()->count();

    $this->seed(LegacyOrphanWorkOrderCostsCleanupSeeder::class);

    expect(Activity::query()->count())->toBe($activities);
});
