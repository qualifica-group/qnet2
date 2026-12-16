<?php

declare(strict_types=1);

use App\Enums\AttributeContext;
use App\Models\ExportRun;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

// The export of a single-category tab of Gestione Richieste carries the tab's
// `productCategoryId`, as the rows request does: its `attr.*` columns can be
// filtered and filled, and only that category's rows are exported.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    $actor = categoryTabGridActor('request-management');
    $actor->givePermissionTo(Permission::findOrCreate('request-management.export', 'web'));
    Sanctum::actingAs($actor);
});

it('exports the tab category rows filtered on an attr column', function () {
    [$category] = categoryTabAttribute(AttributeContext::Quote, 'text', ['code' => 'tab_field']);
    categoryTabRequestQuote([$category])->forceFill(['attribute_values' => ['tab_field' => 'inside']])->save();
    categoryTabRequestQuote([$category])->forceFill(['attribute_values' => ['tab_field' => 'other']])->save();
    categoryTabRequestQuote([ProductCategory::factory()->create()]);

    $response = $this->postJson('/api/exports/request-management', [
        'format' => 'csv',
        'columns' => [['colId' => 'attr.tab_field', 'header' => 'Field']],
        'filterModel' => ['attr.tab_field' => ['filterType' => 'text', 'type' => 'equals', 'filter' => 'inside']],
        'productCategoryId' => $category->id,
    ])->assertCreated();
    $run = ExportRun::findOrFail($response->json('data.export_run.id'));

    expect($run->state['productCategoryId'])->toBe($category->id)
        ->and(array_column(array_slice(categoryTabCsvRows(Storage::disk('local')->get($run->fresh()->file_path)), 1), 0))->toBe(['inside']);
});

it('still refuses an attr filter on the "Tutte" tab, which has no attr columns', function () {
    categoryTabAttribute(AttributeContext::Quote, 'text', ['code' => 'tab_field']);

    $this->postJson('/api/exports/request-management', [
        'format' => 'csv',
        'columns' => [['colId' => 'id', 'header' => 'ID']],
        'filterModel' => ['attr.tab_field' => ['filterType' => 'text', 'type' => 'equals', 'filter' => 'inside']],
    ])->assertUnprocessable()->assertJsonValidationErrors('filterModel.attr.tab_field');
});

it('422s on an unknown productCategoryId', function () {
    $this->postJson('/api/exports/request-management', [
        'format' => 'csv',
        'columns' => [['colId' => 'id', 'header' => 'ID']],
        'productCategoryId' => 999999,
    ])->assertUnprocessable()->assertJsonValidationErrors('productCategoryId');
});
