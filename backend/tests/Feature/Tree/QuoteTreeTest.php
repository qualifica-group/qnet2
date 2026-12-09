<?php

declare(strict_types=1);

use App\Models\BusinessFunction;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\QuoteSystemStatus;
use App\Models\QuoteWorkflowStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/*
 * Spec 0447 (D-4, D-5): GET /api/quotes/tree and /tree/records, the Offerte "Albero".
 */

/**
 * @param  array<int, string>  $levels
 * @return array<string, array<string, mixed>> nodes keyed by their path joined with "/"
 */
function quoteTreeNodes(array $levels): array
{
    return collect(test()->getJson('/api/quotes/tree?'.http_build_query(['levels' => $levels]))->assertOk()->json('data.nodes'))
        ->keyBy(static fn (array $node): string => implode('/', $node['path']))
        ->all();
}

it('denies the tree without quotes.viewAny and rejects a level of another module (AC-006)', function () {
    $allowed = quoteTableUserWith(['viewAny']);
    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/quotes/tree?levels[]=registry')->assertForbidden();

    Sanctum::actingAs($allowed);
    $this->getJson('/api/quotes/tree?levels[]=work_phase')->assertUnprocessable();
});

it('sums revenue, cost, margin and the accepted offers by system status (AC-004)', function () {
    Sanctum::actingAs(quoteTableUserWith(['viewAny']));
    $accepted = Quote::factory()->create(['revenue_net' => 1000, 'cost_net' => 300, 'margin_net' => 700]);
    // Set directly: the model stamps `accepted_at` from the working status on save.
    DB::table('quotes')->where('id', $accepted->id)->update(['accepted_at' => '2026-11-30']);
    Quote::factory()->create(['revenue_net' => 500, 'cost_net' => 100, 'margin_net' => 400]);
    $open = (int) QuoteSystemStatus::query()->where('system_key', 'open')->value('id');

    $node = quoteTreeNodes(['status'])["status:{$open}"];

    expect($node['count'])->toBe(2)
        ->and($node['clients'])->toBe(2)
        ->and($node['values'])->toBe(['revenue_cents' => 150000, 'cost_cents' => 40000, 'margin_cents' => 110000, 'accepted' => 1]);
});

it('hides cost and margin without quotes.viewCosts, revenue stays (AC-004)', function () {
    Sanctum::actingAs(quoteScopedUserWith(['viewAny', 'viewAll']));
    $quote = Quote::factory()->create(['revenue_net' => 1000, 'cost_net' => 300, 'margin_net' => 700]);

    $total = $this->getJson('/api/quotes/tree?levels[]=company')->assertOk()->json('data.total.values');
    $record = $this->getJson('/api/quotes/tree/records')->assertOk()->json('data.records.0');

    expect($total)->toBe(['revenue_cents' => 100000, 'cost_cents' => null, 'margin_cents' => null, 'accepted' => 0])
        ->and($record)->toMatchArray(['id' => $quote->id, 'revenue_cents' => 100000, 'cost_cents' => null, 'margin_cents' => null]);
});

it('takes categories and business function from the revenue lines only, and the client from the opportunity (AC-005)', function () {
    Sanctum::actingAs(quoteTableUserWith(['viewAny']));
    $function = BusinessFunction::factory()->create();
    $revenueRoot = ProductCategory::factory()->create(['business_function_id' => $function->id]);
    $costRoot = ProductCategory::factory()->create(['business_function_id' => BusinessFunction::factory()]);
    $quote = Quote::factory()->create();
    QuoteLine::factory()->create(['quote_id' => $quote->id, 'product_id' => Product::factory()->create(['category_id' => $revenueRoot->id])->id]);
    QuoteLine::factory()->cost()->create(['quote_id' => $quote->id, 'product_id' => Product::factory()->create(['category_id' => $costRoot->id])->id]);

    $nodes = quoteTreeNodes(['business_function', 'parent_category', 'registry']);
    $registry = $quote->opportunity->registry_id;

    expect(array_keys($nodes))->toBe([
        "business_function:{$function->id}",
        "business_function:{$function->id}/parent_category:{$revenueRoot->id}",
        "business_function:{$function->id}/parent_category:{$revenueRoot->id}/registry:{$registry}",
    ]);
});

it('groups by working status name and company, the offers without a company under none', function () {
    Sanctum::actingAs(quoteTableUserWith(['viewAny']));
    $status = QuoteWorkflowStatus::factory()->create(['name' => 'Da richiamare']);
    $twin = QuoteWorkflowStatus::factory()->create(['name' => 'Da richiamare']);
    $company = Company::factory()->create();
    Quote::factory()->create(['quote_workflow_status_id' => $status->id, 'company_id' => $company->id]);
    Quote::factory()->create(['quote_workflow_status_id' => $twin->id]);

    $nodes = quoteTreeNodes(['workflow_status', 'company']);

    expect($nodes["workflow_status:{$status->id}"]['count'])->toBe(2)
        ->and($nodes["workflow_status:{$status->id}"]['label'])->toBe('Da richiamare')
        ->and($nodes["workflow_status:{$status->id}/company:{$company->id}"]['count'])->toBe(1)
        ->and($nodes["workflow_status:{$status->id}/company:none"]['count'])->toBe(1);
});

it('lists the offers of a node, newest first, only those the actor sees (AC-006)', function () {
    $user = quoteScopedUserWith(['viewAny', 'viewCosts']);
    Sanctum::actingAs($user);
    $older = Quote::factory()->create(['supervisor_id' => $user->id]);
    $newer = Quote::factory()->create(['supervisor_id' => $user->id]);
    Quote::factory()->create();

    $records = $this->getJson('/api/quotes/tree/records?path[]=supervisor:'.$user->id)->assertOk()->json('data.records');

    expect(array_column($records, 'id'))->toBe([$newer->id, $older->id])
        ->and($records[0])->toHaveKeys(['code', 'title', 'client', 'status', 'workflow_status', 'accepted_at']);
});
