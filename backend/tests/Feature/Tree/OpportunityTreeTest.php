<?php

declare(strict_types=1);

use App\Models\BusinessFunction;
use App\Models\Opportunity;
use App\Models\OpportunityProductLine;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteSystemStatus;
use App\Models\QuoteWorkflowStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/*
 * Spec 0447 (D-3, D-5): GET /api/opportunities/tree and /tree/records, the Opportunita' "Albero".
 */

function opportunityTreeUser(bool $viewAll = true): User
{
    foreach (['viewAny', 'viewAll'] as $ability) {
        Permission::findOrCreate("opportunities.{$ability}");
    }

    $user = User::factory()->create();
    $user->givePermissionTo($viewAll ? ['opportunities.viewAny', 'opportunities.viewAll'] : ['opportunities.viewAny']);

    return $user;
}

/**
 * @param  array<int, string>  $levels
 * @return array<string, array<string, mixed>> nodes keyed by their path joined with "/"
 */
function opportunityTreeNodes(array $levels): array
{
    return collect(test()->getJson('/api/opportunities/tree?'.http_build_query(['levels' => $levels]))->assertOk()->json('data.nodes'))
        ->keyBy(static fn (array $node): string => implode('/', $node['path']))
        ->all();
}

function opportunityTreeSystemStatusId(string $systemKey): int
{
    return (int) QuoteSystemStatus::query()->where('system_key', $systemKey)->value('id');
}

it('denies the tree without opportunities.viewAny and rejects a level of another module (AC-006)', function () {
    $allowed = opportunityTreeUser();
    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/opportunities/tree?levels[]=registry')->assertForbidden();

    Sanctum::actingAs($allowed);
    $this->getJson('/api/opportunities/tree?levels[]=work_phase')->assertUnprocessable();
});

it('puts an opportunity without offers under open and one with offers under each of their system statuses, counted once (AC-002)', function () {
    Sanctum::actingAs(opportunityTreeUser());
    $won = QuoteWorkflowStatus::factory()->global()->system('closed_won')->create();
    $bare = Opportunity::factory()->create();
    $both = Opportunity::factory()->create();
    Quote::factory()->for($both)->create();
    Quote::factory()->for($both)->create(['quote_workflow_status_id' => $won->id]);

    $nodes = opportunityTreeNodes(['status']);
    $open = opportunityTreeSystemStatusId('open');
    $closedWon = opportunityTreeSystemStatusId('closed_won');

    expect($nodes["status:{$open}"]['count'])->toBe(2)
        ->and($nodes["status:{$closedWon}"]['count'])->toBe(1)
        ->and($nodes["status:{$open}"]['label'])->not->toBeNull()
        ->and($bare->quotes()->count())->toBe(0);
});

it('sums the estimated and weighted values and counts the offers (AC-003)', function () {
    Sanctum::actingAs(opportunityTreeUser());
    $registry = Opportunity::factory()->create(['estimated_value' => 1000, 'success_probability' => 50])->registry_id;
    $second = Opportunity::factory()->create(['registry_id' => $registry, 'estimated_value' => 500, 'success_probability' => null]);
    Quote::factory()->count(2)->for($second)->create();

    $node = opportunityTreeNodes(['registry'])["registry:{$registry}"];

    expect($node['count'])->toBe(2)
        ->and($node['clients'])->toBe(1)
        ->and($node['values'])->toBe(['estimated_cents' => 150000, 'weighted_cents' => 50000, 'quotes' => 2]);
});

it('groups by the effective business function and the parent category of the product lines', function () {
    Sanctum::actingAs(opportunityTreeUser());
    $function = BusinessFunction::factory()->create();
    $root = ProductCategory::factory()->create(['business_function_id' => $function->id]);
    $child = ProductCategory::factory()->create(['parent_id' => $root->id, 'business_function_id' => null]);
    $opportunity = Opportunity::factory()->create();
    OpportunityProductLine::factory()->create(['opportunity_id' => $opportunity->id, 'product_category_id' => $child->id]);

    $nodes = opportunityTreeNodes(['business_function', 'parent_category', 'sub_category']);

    expect($nodes["business_function:{$function->id}"]['count'])->toBe(1)
        ->and($nodes["business_function:{$function->id}/parent_category:{$root->id}/sub_category:{$child->id}"]['label'])->toBe($child->name);
});

it('keeps only the opportunities the actor sees, in the tree and in the node records (AC-006)', function () {
    $user = opportunityTreeUser(viewAll: false);
    Sanctum::actingAs($user);
    $mine = Opportunity::factory()->create(['supervisor_id' => $user->id]);
    Opportunity::factory()->create();

    $response = $this->getJson('/api/opportunities/tree?levels[]=supervisor')->assertOk();
    $records = $this->getJson('/api/opportunities/tree/records?path[]=supervisor:'.$user->id)->assertOk()->json('data.records');

    expect($response->json('data.total.count'))->toBe(1)
        ->and($records)->toHaveCount(1)
        ->and($records[0])->toMatchArray(['id' => $mine->id, 'name' => $mine->name]);
});
