<?php

declare(strict_types=1);

use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\Referent;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

// User request 2026-12-04: the Commesse grid shows the offer's Commerciale, Partner
// commerciale and Segnalatore, so the commesse in progress of one of them can be
// counted with the column's set filter.

uses(RefreshDatabase::class);

dataset('offer referent columns', [
    'commercial' => ['commercial', 'commercial_id'],
    'commercial partner' => ['commercial_partner', 'commercial_partner_id'],
    'reporter' => ['reporter', 'reporter_id'],
]);

function workOrderForOfferReferent(string $foreignKey, ?string $referent, string $title): WorkOrder
{
    $referentId = $referent === null ? null : Referent::factory()->create(['name' => $referent])->id;

    return WorkOrder::factory()->create([
        'title' => $title,
        'quote_id' => Quote::factory()->create([$foreignKey => $referentId])->id,
    ]);
}

/**
 * @param  array<string, mixed>  $payload
 * @return array<int, array<string, mixed>>
 */
function offerReferentGridRows(array $payload = []): array
{
    return test()->postJson('/api/tables/work-orders/rows', ['startRow' => 0, 'endRow' => 25, ...$payload])
        ->assertOk()
        ->json('items');
}

it('declares the three read-only referent columns right after the registry, set-filtered and sortable', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny', 'update']));

    $columns = collect($this->getJson('/api/tables/work-orders/columns')->assertOk()->json('data.columns'))->values();
    $registryIndex = $columns->search(static fn (array $column): bool => $column['id'] === 'registry');
    $referents = $columns->slice($registryIndex + 1, 3)->values();

    expect($referents->pluck('id')->all())->toBe(['commercial', 'commercial_partner', 'reporter']);

    $referents->each(function (array $column): void {
        expect($column)->toMatchArray([
            'label' => "workOrders.columns.{$column['id']}",
            'visible' => true,
            'sortable' => true,
            'filterType' => 'set',
        ])->and($column['editable'] ?? false)->toBeFalse();
    });
});

it('keeps the three columns visible on a parent category page', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));
    categoryTabSaveFilters('work-orders', workOrderCategoryFilters(ProductCategory::factory()->create()))->assertOk();

    $columns = collect(categoryTabConfigColumns('work-orders'))->keyBy('id');

    foreach (['commercial', 'commercial_partner', 'reporter'] as $id) {
        expect($columns[$id]['visible'])->toBeTrue();
    }
});

it('projects the offer referent as {id, name}, null when the offer has none', function (string $column, string $foreignKey) {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));
    $workOrder = workOrderForOfferReferent($foreignKey, 'Mario Rossi', 'With');
    workOrderForOfferReferent($foreignKey, null, 'Without');

    $rows = collect(offerReferentGridRows())->keyBy('title');

    expect($rows['With'][$column])->toBe(['id' => $workOrder->quote->{$foreignKey}, 'name' => 'Mario Rossi'])
        ->and($rows['Without'][$column])->toBeNull();
})->with('offer referent columns');

it('filters by referent name, the blank entry matching the offers without one', function (string $column, string $foreignKey) {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));
    workOrderForOfferReferent($foreignKey, 'Mario Rossi', 'Mario');
    workOrderForOfferReferent($foreignKey, 'Anna Bianchi', 'Anna');
    workOrderForOfferReferent($foreignKey, null, 'Nobody');

    $titles = static fn (array $values): array => collect(offerReferentGridRows([
        'filterModel' => [$column => ['filterType' => 'set', 'values' => $values]],
    ]))->pluck('title')->sort()->values()->all();

    expect($titles(['Mario Rossi']))->toBe(['Mario'])
        ->and($titles(['Mario Rossi', null]))->toBe(['Mario', 'Nobody']);
})->with('offer referent columns');

it('sorts by referent name', function (string $column, string $foreignKey) {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));
    workOrderForOfferReferent($foreignKey, 'Anna Bianchi', 'A');
    workOrderForOfferReferent($foreignKey, 'Zeno Verdi', 'Z');

    $names = collect(offerReferentGridRows(['sortModel' => [['colId' => $column, 'sort' => 'desc']]]))
        ->pluck("{$column}.name")->all();

    expect($names)->toBe(['Zeno Verdi', 'Anna Bianchi']);
})->with('offer referent columns');

it('distinct values list only the referents reached by a work order, plus the blank entry', function (string $column, string $foreignKey) {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));
    workOrderForOfferReferent($foreignKey, 'Zeno Verdi', 'Z');
    workOrderForOfferReferent($foreignKey, 'Anna Bianchi', 'A');
    workOrderForOfferReferent($foreignKey, null, 'Nobody');
    Referent::factory()->create(['name' => 'Unrelated Referent']);

    $values = $this->postJson('/api/tables/work-orders/values', ['columnId' => $column, 'limit' => 25])
        ->assertOk()->json('data.values');

    expect($values)->toContain('Anna Bianchi', 'Zeno Verdi', null)
        ->not->toContain('Unrelated Referent');
})->with('offer referent columns');
