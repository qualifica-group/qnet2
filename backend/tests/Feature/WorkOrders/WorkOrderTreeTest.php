<?php

use App\Enums\PurchaseInvoiceType;
use App\Enums\WorkOrderType;
use App\Enums\WorkOrderWorkPhase;
use App\Models\BusinessFunction;
use App\Models\Company;
use App\Models\CompanySite;
use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Models\OperationalSite;
use App\Models\OpportunityProductLine;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Models\Referent;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderCost;
use App\Support\OperationalSiteLabel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/*
 * Spec 0445: GET /api/work-orders/tree, the Commesse "Albero".
 * REQUIREMENT CHANGED (spec 0447, D-5): shared tree contract, a node carries `count`, `clients` and `values`.
 */

function workOrderTreeUser(bool $withAmounts = true): User
{
    $user = workOrderUserWith(['viewAny']);

    foreach (['viewContractData', 'viewCosts'] as $ability) {
        Permission::findOrCreate("work-orders.{$ability}");
    }

    if ($withAmounts) {
        $user->givePermissionTo(['work-orders.viewContractData', 'work-orders.viewCosts']);
    }

    return $user;
}

/**
 * @param  array<int, string>  $levels
 */
function workOrderTreeRequest(array $levels, array $extra = []): TestResponse
{
    return test()->getJson('/api/work-orders/tree?'.http_build_query(['levels' => $levels, ...$extra]));
}

/**
 * @return array<string, array<string, mixed>> nodes keyed by their path joined with "/"
 */
function workOrderTreeNodes(TestResponse $response): array
{
    return collect($response->assertOk()->json('data.nodes'))
        ->keyBy(static fn (array $node): string => implode('/', $node['path']))
        ->all();
}

function workOrderTreeRegistryId(WorkOrder $workOrder): int
{
    return (int) $workOrder->quote->opportunity->registry_id;
}

it('denies the tree without work-orders.viewAny (AC-001)', function () {
    Sanctum::actingAs(User::factory()->create());

    workOrderTreeRequest(['work_phase'])->assertForbidden();
});

it('rejects invalid levels (AC-002)', function (array $query) {
    Sanctum::actingAs(workOrderTreeUser());

    test()->getJson('/api/work-orders/tree?'.http_build_query($query))->assertUnprocessable();
})->with([
    'missing' => [[]],
    'repeated' => [['levels' => ['company', 'company']]],
    'six levels' => [['levels' => ['business_function', 'company', 'work_phase', 'workflow_status', 'supervisor', 'registry']]],
    'unknown' => [['levels' => ['type']]],
    'parent category not an integer' => [['levels' => ['company'], 'parent_category' => 'x']],
]);

it('groups by working phase then client, each node with its count (AC-003)', function () {
    Sanctum::actingAs(workOrderTreeUser());
    $a = WorkOrder::factory()->create();
    WorkOrder::factory()->create(['quote_id' => $a->quote_id]);
    $c = WorkOrder::factory()->create();
    $c->forceFill(['work_phase' => WorkOrderWorkPhase::Completed])->save();

    $response = workOrderTreeRequest(['work_phase', 'registry']);
    $nodes = workOrderTreeNodes($response);
    $registryA = workOrderTreeRegistryId($a);
    $registryC = workOrderTreeRegistryId($c);

    expect(array_keys($nodes))->toEqualCanonicalizing([
        'work_phase:to_plan', "work_phase:to_plan/registry:{$registryA}",
        'work_phase:completed', "work_phase:completed/registry:{$registryC}",
    ])
        ->and($nodes['work_phase:to_plan']['count'])->toBe(2)
        ->and($nodes['work_phase:to_plan']['clients'])->toBe(1)
        ->and($nodes['work_phase:to_plan']['label'])->toBeNull()
        ->and($nodes["work_phase:to_plan/registry:{$registryA}"]['label'])->toBe($a->quote->opportunity->registry->name)
        ->and($nodes['work_phase:completed']['count'])->toBe(1)
        ->and($response->json('data.total.count'))->toBe(3)
        ->and($response->json('data.total.clients'))->toBe(2)
        ->and($response->json('data.levels'))->toBe(['work_phase', 'registry']);
});

it('lists a commessa under each of its supervisors, counted once above, and the unassigned under none (AC-004, AC-005)', function () {
    Sanctum::actingAs(workOrderTreeUser());
    $first = User::factory()->create(['name' => 'Anna Rossi']);
    $second = User::factory()->create(['name' => 'Bruno Bianchi']);
    $shared = WorkOrder::factory()->create();
    $shared->supervisors()->attach([$first->id, $second->id]);
    WorkOrder::factory()->create();

    $response = workOrderTreeRequest(['supervisor']);
    $nodes = workOrderTreeNodes($response);

    expect($nodes["supervisor:{$first->id}"]['count'])->toBe(1)
        ->and($nodes["supervisor:{$first->id}"]['label'])->toBe('Anna Rossi')
        ->and($nodes["supervisor:{$second->id}"]['count'])->toBe(1)
        ->and($nodes['supervisor:none']['count'])->toBe(1)
        ->and($nodes['supervisor:none']['label'])->toBeNull()
        ->and($response->json('data.total.count'))->toBe(2);
});

// REQUIREMENT CHANGED (spec 0446): the business function is the category's effective one, read on the fly, never the row's stored value.
it('groups by the business function of the categories of the offer opportunity, computed on the fly', function () {
    Sanctum::actingAs(workOrderTreeUser());
    $workOrder = WorkOrder::factory()->create();
    $company = Company::factory()->create();
    $workOrder->quote->forceFill(['company_id' => $company->id])->save();
    $function = BusinessFunction::factory()->create(['name' => 'Formazione']);
    $stale = BusinessFunction::factory()->create(['name' => 'ISO']);
    $root = ProductCategory::factory()->create(['business_function_id' => $function->id]);
    $child = ProductCategory::factory()->create(['parent_id' => $root->id, 'business_function_id' => null]);
    OpportunityProductLine::factory()->create(['opportunity_id' => $workOrder->quote->opportunity_id, 'product_category_id' => $child->id]);

    $nodes = workOrderTreeNodes(workOrderTreeRequest(['business_function', 'company']));

    expect($nodes["business_function:{$function->id}"]['label'])->toBe('Formazione')
        ->and($nodes["business_function:{$function->id}/company:{$company->id}"]['count'])->toBe(1)
        ->and($nodes["business_function:{$function->id}/company:{$company->id}"]['label'])->toBe($company->denomination)
        ->and($nodes)->not->toHaveKey("business_function:{$stale->id}");
});

it('sums revenue, MOL and the collected brought to the net (AC-006, AC-007)', function () {
    Sanctum::actingAs(workOrderTreeUser());
    $workOrder = WorkOrder::factory()->create();
    contractDataLine($workOrder, 'consultancy', 1000);
    WorkOrderCost::factory()->create(['work_order_id' => $workOrder->id, 'net_amount' => 200, 'total_amount' => 200]);
    PurchaseInvoiceLine::factory()->create(['work_order_id' => $workOrder->id, 'net_amount' => '100.00']);
    $payslip = PurchaseInvoice::factory()->create(['document_type' => PurchaseInvoiceType::Payslip]);
    PurchaseInvoiceLine::factory()->create(['purchase_invoice_id' => $payslip->id, 'work_order_id' => $workOrder->id, 'net_amount' => '999.00']);
    $invoice = Invoice::factory()->create(['work_order_id' => $workOrder->id, 'net_amount' => 100, 'vat_amount' => 22, 'total_amount' => 122]);
    InvoiceInstallment::factory()->create(['invoice_id' => $invoice->id, 'amount' => 122, 'collected_amount' => 61]);

    $response = workOrderTreeRequest(['work_phase']);
    $node = workOrderTreeNodes($response)['work_phase:to_plan'];

    expect($node['values']['revenue_cents'])->toBe(100000)
        ->and($node['values']['mol_cents'])->toBe(70000)
        ->and($node['values']['collected_cents'])->toBe(5000);
});

it('hides the amounts from whoever does not see the contract data (AC-010)', function () {
    Sanctum::actingAs(workOrderTreeUser(withAmounts: false));
    $workOrder = WorkOrder::factory()->create();
    contractDataLine($workOrder, 'consultancy', 1000);

    $response = workOrderTreeRequest(['work_phase']);
    $node = workOrderTreeNodes($response)['work_phase:to_plan'];

    // REQUIREMENT CHANGED (spec 0447, D-5): no `amounts_visible` flag, a hidden value is null.
    expect($node['values']['revenue_cents'])->toBeNull()
        ->and($node['values']['mol_cents'])->toBeNull()
        ->and($node['values']['collected_cents'])->toBeNull()
        ->and($node['count'])->toBe(1);
});

it('shows only the commesse the actor may see (AC-008)', function () {
    foreach (['viewAny', 'viewAll'] as $ability) {
        Permission::findOrCreate("work-orders.{$ability}");
    }
    $actor = User::factory()->create();
    $actor->givePermissionTo('work-orders.viewAny');
    Sanctum::actingAs($actor);
    $mine = WorkOrder::factory()->create();
    $mine->supervisors()->attach($actor->id);
    WorkOrder::factory()->create();

    $response = workOrderTreeRequest(['work_phase']);

    expect($response->assertOk()->json('data.total.count'))->toBe(1);
});

it('leaves the project commesse out (AC-009)', function () {
    Sanctum::actingAs(workOrderTreeUser());
    WorkOrder::factory()->create();
    WorkOrder::factory()->create(['type' => WorkOrderType::Project]);

    expect(workOrderTreeRequest(['company'])->assertOk()->json('data.total.count'))->toBe(1);
});

it('keeps only the commesse of the page parent category branch (AC-009)', function () {
    $root = ProductCategory::factory()->create();
    $child = ProductCategory::factory()->create(['parent_id' => $root->id]);
    categoryTabWorkOrder([$root]);
    categoryTabWorkOrder([$child]);
    categoryTabWorkOrder([ProductCategory::factory()->create()]);
    $actor = categoryTabGridActor('work-orders');
    $actor->givePermissionTo('work-orders.viewAny');
    Sanctum::actingAs($actor);

    expect(workOrderTreeRequest(['company'], ['parent_category' => $root->id])->assertOk()->json('data.total.count'))->toBe(2)
        ->and(workOrderTreeRequest(['company'])->assertOk()->json('data.total.count'))->toBe(3);
});

it('groups by the offer site, operational site and referents, the commesse without one under none', function () {
    Sanctum::actingAs(workOrderTreeUser());
    $site = CompanySite::factory()->create(['name' => 'Sede Napoli']);
    $commercial = Referent::factory()->create(['name' => 'Mario Bianchi']);
    $reporter = Referent::factory()->create(['name' => 'Luca Verdi']);
    $workOrder = WorkOrder::factory()->create();
    $workOrder->quote->forceFill(['company_site_id' => $site->id, 'commercial_id' => $commercial->id, 'reporter_id' => $reporter->id])->save();
    WorkOrder::factory()->create();

    $nodes = workOrderTreeNodes(workOrderTreeRequest(['company_site', 'commercial', 'reporter']));

    expect($nodes["company_site:{$site->id}"]['label'])->toBe('Sede Napoli')
        ->and($nodes["company_site:{$site->id}/commercial:{$commercial->id}"]['label'])->toBe('Mario Bianchi')
        ->and($nodes["company_site:{$site->id}/commercial:{$commercial->id}/reporter:{$reporter->id}"]['count'])->toBe(1)
        ->and($nodes["company_site:{$site->id}/commercial:{$commercial->id}/reporter:{$reporter->id}"]['label'])->toBe('Luca Verdi')
        ->and($nodes['company_site:none/commercial:none/reporter:none']['count'])->toBe(1);
});

it('names an operational site by its alias or address', function () {
    Sanctum::actingAs(workOrderTreeUser());
    $site = OperationalSite::factory()->create();
    $workOrder = WorkOrder::factory()->create();
    $workOrder->quote->forceFill(['operational_site_id' => $site->id])->save();

    $nodes = workOrderTreeNodes(workOrderTreeRequest(['operational_site']));

    expect($nodes["operational_site:{$site->id}"]['label'])->toBe(OperationalSiteLabel::displayName($site->load('addresses.city')))
        ->and($nodes["operational_site:{$site->id}"]['count'])->toBe(1);
});

it('groups by the parent category and subcategory of the revenue lines, an old linked root counting as its current one', function () {
    Sanctum::actingAs(workOrderTreeUser());
    $root = ProductCategory::factory()->create(['name' => 'Formazione']);
    $oldRoot = ProductCategory::factory()->create(['name' => '[OLD] FORMAZIONE', 'current_category_id' => $root->id]);
    $oldSub = ProductCategory::factory()->create(['name' => '[OLD] FOR_Classi_GOL', 'parent_id' => $oldRoot->id]);
    $current = WorkOrder::factory()->create();
    contractDataLine($current, 'consultancy', 100)->product->update(['category_id' => $root->id]);
    $legacy = WorkOrder::factory()->create();
    contractDataLine($legacy, 'consultancy', 100)->product->update(['category_id' => $oldSub->id]);

    $nodes = workOrderTreeNodes(workOrderTreeRequest(['parent_category', 'sub_category']));

    expect($nodes["parent_category:{$root->id}"]['count'])->toBe(2)
        ->and($nodes["parent_category:{$root->id}"]['label'])->toBe('Formazione')
        ->and($nodes)->not->toHaveKey("parent_category:{$oldRoot->id}")
        ->and($nodes["parent_category:{$root->id}/sub_category:{$oldSub->id}"]['label'])->toBe('[OLD] FOR_Classi_GOL')
        ->and($nodes["parent_category:{$root->id}/sub_category:none"]['count'])->toBe(1);
});
