<?php

use App\Migrations\Support\CostProductCatalogue;
use App\Models\Product;
use App\Models\QuoteLine;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderCost;
use Database\Seeders\LegacyOrphanWorkOrderCostsCleanupSeeder;
use Database\Seeders\LegacyOrphanWorkOrderCostsRestoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->workOrder = WorkOrder::factory()->create(['old_id' => 15056]);
    $this->line = QuoteLine::factory()->create();
    $this->product = Product::factory()->costOnly()->create(['old_source' => CostProductCatalogue::EXPENSE_REPORTS, 'old_id' => 5]);

    // The import wrote the same legacy cost unattributed and on the service's line, without activity log.
    $this->importedPair = fn (float $quantity, float $unitPrice): array => activity()->withoutLogs(fn (): array => [
        WorkOrderCost::factory()->create([
            'work_order_id' => $this->workOrder->id,
            'product_id' => $this->product->id,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'net_amount' => $quantity * $unitPrice,
            'additional_description' => 'ANNUNZIATA',
        ]),
        WorkOrderCost::factory()->create([
            'work_order_id' => $this->workOrder->id,
            'product_id' => $this->product->id,
            'quote_line_id' => $this->line->id,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'net_amount' => $quantity * $unitPrice,
            'additional_description' => 'Annunziata',
        ]),
    ]);
});

it('restores the unattributed cost the cleanup deleted after a user had deleted its copy on the line', function () {
    [$orphan, $onLine] = ($this->importedPair)(95, 18.75);
    $this->actingAs(User::factory()->create());
    $onLine->delete();
    $orphan->update(['additional_description' => 'DAVIDE ANNUNZIATA']);
    auth()->logout();
    $this->seed(LegacyOrphanWorkOrderCostsCleanupSeeder::class);

    $this->seed(LegacyOrphanWorkOrderCostsRestoreSeeder::class);

    $restored = WorkOrderCost::query()->find($orphan->id);
    expect($restored)->not->toBeNull()
        ->and($restored->quote_line_id)->toBe($this->line->id)
        ->and($restored->additional_description)->toBe('DAVIDE ANNUNZIATA')
        ->and($restored->net_amount)->toBe('1781.25')
        ->and(WorkOrderCost::query()->where('work_order_id', $this->workOrder->id)->count())->toBe(1);
});

it('leaves deleted the cost whose copy on the line is still there or was entered again', function () {
    [$duplicate] = ($this->importedPair)(95, 18.75);
    [$readded, $onLine] = ($this->importedPair)(80, 20);
    $this->actingAs(User::factory()->create());
    $onLine->delete();
    WorkOrderCost::factory()->create([
        'work_order_id' => $this->workOrder->id,
        'product_id' => $this->product->id,
        'quote_line_id' => $this->line->id,
        'quantity' => 80,
        'unit_price' => 20,
    ]);
    auth()->logout();
    $this->seed(LegacyOrphanWorkOrderCostsCleanupSeeder::class);

    $this->seed(LegacyOrphanWorkOrderCostsRestoreSeeder::class);

    expect(WorkOrderCost::query()->whereKey([$duplicate->id, $readded->id])->exists())->toBeFalse()
        ->and(WorkOrderCost::query()->where('work_order_id', $this->workOrder->id)->count())->toBe(2);
});

it('changes nothing on a re-run', function () {
    [$orphan, $onLine] = ($this->importedPair)(95, 18.75);
    $this->actingAs(User::factory()->create());
    $onLine->delete();
    auth()->logout();
    $this->seed(LegacyOrphanWorkOrderCostsCleanupSeeder::class);
    $this->seed(LegacyOrphanWorkOrderCostsRestoreSeeder::class);
    $activities = Activity::query()->count();

    $this->seed(LegacyOrphanWorkOrderCostsRestoreSeeder::class);
    $this->seed(LegacyOrphanWorkOrderCostsCleanupSeeder::class);

    expect(Activity::query()->count())->toBe($activities)
        ->and(WorkOrderCost::query()->whereKey($orphan->id)->exists())->toBeTrue();
});
