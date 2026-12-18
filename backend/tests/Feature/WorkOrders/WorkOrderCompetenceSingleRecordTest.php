<?php

use App\Enums\WorkOrderType;
use App\Models\Product;
use App\Models\QuoteLine;
use App\Models\WorkOrder;
use App\Services\WorkOrders\WorkOrderVisibilityScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/**
 * The competence tier on ONE commessa (opening it, the policy) is checked with
 * indexed EXISTS instead of the list's set of ids (production 2026-12-18: ~250 ms
 * per check, run several times per opening). Both shapes must agree on every
 * source of a commessa's categories.
 */
uses(RefreshDatabase::class);

it('checks one commessa against the competence exactly as the list does, on every source', function () {
    [$function, $covered] = competenceVisibilityCategory();
    [, $foreign] = competenceVisibilityCategory();

    // Its own offer, an offer reached through one of its lines, standalone lines and products.
    $mono = categoryTabWorkOrder([$covered]);
    $costOnly = categoryTabWorkOrder([$covered], cost: true);
    $foreignMono = categoryTabWorkOrder([$foreign]);
    $multi = categoryTabMultiWorkOrder(categoryTabQuote([$foreign]), categoryTabQuote([$covered]));
    $mixedQuote = categoryTabQuote([$foreign, $covered]);
    $partial = WorkOrder::factory()->create(['quote_id' => null, 'type' => WorkOrderType::Processing]);
    $partial->quoteLines()->attach(QuoteLine::query()->where('quote_id', $mixedQuote->id)->orderBy('id')->value('id'));
    $standaloneLine = WorkOrder::factory()->create(['quote_id' => null, 'type' => WorkOrderType::Processing]);
    DB::table('work_order_product_lines')->insert(['work_order_id' => $standaloneLine->id, 'product_category_id' => $covered->id]);
    $standaloneProduct = WorkOrder::factory()->create(['quote_id' => null, 'type' => WorkOrderType::Processing]);
    DB::table('work_order_products')->insert(['work_order_id' => $standaloneProduct->id, 'product_id' => Product::factory()->create(['category_id' => $covered->id])->id]);
    $empty = WorkOrder::factory()->create(['quote_id' => null, 'type' => WorkOrderType::Processing]);

    $actor = competenceVisibilityActor('work-orders');
    grantCompetence($actor, $function, $covered);

    $listed = WorkOrderVisibilityScope::scopeToActor(WorkOrder::query(), $actor)->pluck('id')->sort()->values()->all();
    $opened = WorkOrder::query()->get()
        ->filter(static fn (WorkOrder $workOrder): bool => WorkOrderVisibilityScope::isVisibleTo($actor, WorkOrder::query()->findOrFail($workOrder->id)))
        ->pluck('id')->sort()->values()->all();

    expect($listed)->toBe(collect([$mono, $multi, $partial, $standaloneLine, $standaloneProduct])->pluck('id')->sort()->values()->all())
        ->and($opened)->toBe($listed)
        ->and($listed)->not->toContain($costOnly->id, $foreignMono->id, $empty->id);
});
