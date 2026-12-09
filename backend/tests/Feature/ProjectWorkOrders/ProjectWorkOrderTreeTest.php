<?php

declare(strict_types=1);

use App\Enums\WorkOrderType;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

// The "Albero" of Commesse di Progetto (user request 2026-12-09): the Commesse tree on the project commesse,
// gated by project-work-orders.viewAny.

uses(RefreshDatabase::class);

it('denies the tree and its records without project-work-orders.viewAny, work-orders.viewAny not being enough', function () {
    Sanctum::actingAs(workOrderUserWith(['viewAny']));

    $this->getJson('/api/project-work-orders/tree?'.http_build_query(['levels' => ['company']]))->assertForbidden();
    $this->getJson('/api/project-work-orders/tree/records?'.http_build_query(['path' => []]))->assertForbidden();
});

it('groups and lists the project commesse only', function () {
    Sanctum::actingAs(projectWorkOrderViewer());
    $project = typedWorkOrder(WorkOrderType::Project);
    typedWorkOrder(WorkOrderType::Processing);

    $tree = $this->getJson('/api/project-work-orders/tree?'.http_build_query(['levels' => ['company']]))->assertOk();
    $records = $this->getJson('/api/project-work-orders/tree/records?'.http_build_query(['path' => []]))->assertOk();

    expect($tree->json('data.total.count'))->toBe(1)
        ->and(collect($records->json('data.records'))->pluck('id')->all())->toBe([$project->id]);
});

it('keeps only the project commesse of the page parent category branch', function () {
    $root = ProductCategory::factory()->create();
    $inBranch = categoryTabWorkOrder([ProductCategory::factory()->create(['parent_id' => $root->id])]);
    $inBranch->forceFill(['type' => WorkOrderType::Project])->save();
    categoryTabWorkOrder([ProductCategory::factory()->create()])->forceFill(['type' => WorkOrderType::Project])->save();
    $actor = categoryTabGridActor('work-orders');
    // REQUIREMENT CHANGED (2026-12-09): project commesse beyond the team need their own viewAll.
    $actor->givePermissionTo([Permission::findOrCreate('project-work-orders.viewAny'), Permission::findOrCreate('project-work-orders.viewAll')]);
    Sanctum::actingAs($actor);

    $count = fn (array $extra): int => $this->getJson('/api/project-work-orders/tree?'.http_build_query(['levels' => ['company'], ...$extra]))->assertOk()->json('data.total.count');

    expect($count(['parent_category' => $root->id]))->toBe(1)
        ->and($count([]))->toBe(2);
});
