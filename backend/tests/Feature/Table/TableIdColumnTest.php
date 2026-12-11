<?php

use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

/**
 * The `id` column is sortable and filterable on every grid, like `old_id`:
 * number condition filter, no capped value checklist on the injected default
 * (InjectsDefaultIdColumn) nor on the declared ones that adopted it (user
 * decision 2026-12-11).
 */
function idColumnSuperAdmin(): User
{
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super-admin'));

    return $admin;
}

it('sorts and filters by id on every grid', function () {
    Sanctum::actingAs(idColumnSuperAdmin());

    foreach (array_keys(config('tables.definitions')) as $domain) {
        $column = collect($this->getJson("/api/tables/{$domain}/columns")->assertOk()->json('data.columns'))
            ->firstWhere('id', 'id');

        expect($column)->not->toBeNull("{$domain} does not expose id")
            ->sortable->toBeTrue("{$domain} id is not sortable")
            ->filterable->toBeTrue("{$domain} id is not filterable")
            ->filterType->toBe('number');

        $this->postJson("/api/tables/{$domain}/rows", [
            'startRow' => 0,
            'endRow' => 25,
            'filterModel' => ['id' => ['filterType' => 'number', 'type' => 'equals', 'filter' => 1]],
            'sortModel' => [['colId' => 'id', 'sort' => 'desc']],
        ])->assertOk();
    }
});

it('filters the work orders by id with the number condition only, never a capped value checklist', function () {
    Sanctum::actingAs(idColumnSuperAdmin());

    $first = WorkOrder::factory()->create();
    $second = WorkOrder::factory()->create();
    $third = WorkOrder::factory()->create();

    $column = collect($this->getJson('/api/tables/work-orders/columns')->assertOk()->json('data.columns'))
        ->firstWhere('id', 'id');

    expect($column['hasFilterValues'])->toBeFalse();

    $filtered = fn (array $filter): array => array_column($this->postJson('/api/tables/work-orders/rows', [
        'startRow' => 0,
        'endRow' => 25,
        'filterModel' => ['id' => ['filterType' => 'number', ...$filter]],
        'sortModel' => [['colId' => 'id', 'sort' => 'asc']],
    ])->assertOk()->json('items'), 'id');

    expect($filtered(['type' => 'equals', 'filter' => $second->id]))->toBe([$second->id])
        ->and($filtered(['type' => 'greaterThan', 'filter' => $first->id]))->toBe([$second->id, $third->id])
        ->and($filtered(['type' => 'inRange', 'filter' => $first->id, 'filterTo' => $second->id]))->toBe([$first->id, $second->id]);
});
