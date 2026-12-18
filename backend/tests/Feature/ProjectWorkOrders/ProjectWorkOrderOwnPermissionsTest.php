<?php

use App\Enums\WorkOrderType;
use App\Models\EmploymentProfile;
use App\Models\Quote;
use App\Models\User;
use App\Services\WorkOrders\WorkOrderNotable;
use App\Services\WorkOrders\WorkOrderVisibilityScope;
use Database\Seeders\ProjectWorkOrderPermissionsAlignmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

// "Commesse di Progetto" has its own create and see-all permissions (user
// decision 2026-12-09): the Commesse tiers never reach a project commessa,
// whose team or `project-work-orders.viewAll` decide who sees it.

uses(RefreshDatabase::class);

/** A user who lists and opens both modules, holding $extra too. */
function ownPermissionsActor(string ...$extra): User
{
    $user = User::factory()->create();

    foreach (['work-orders.viewAny', 'work-orders.view', 'project-work-orders.viewAny', 'project-work-orders.view', ...$extra] as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }

    return $user;
}

/** @return array<int, int> */
function ownPermissionsProjectIds(): array
{
    return array_column(test()->postJson('/api/tables/project-work-orders/rows', ['startRow' => 0, 'endRow' => 50])->assertOk()->json('items'), 'id');
}

it('keeps every project commessa out of work-orders.viewAll, which still sees every processing one', function () {
    $project = typedWorkOrder(WorkOrderType::Project);
    $processing = typedWorkOrder(WorkOrderType::Processing);
    Sanctum::actingAs(ownPermissionsActor('work-orders.viewAll'));

    expect(ownPermissionsProjectIds())->toBe([]);
    $this->getJson("/api/work-orders/{$project->id}")->assertForbidden();
    $this->getJson("/api/work-orders/{$processing->id}")->assertOk();
});

it('keeps a project commessa out of the competence tier, even the "all categories" one', function () {
    $project = typedWorkOrder(WorkOrderType::Project);
    $actor = ownPermissionsActor('work-orders.viewCompetence');
    EmploymentProfile::factory()->coversAllProductCategories()->create(['user_id' => $actor->id]);
    Sanctum::actingAs($actor);

    expect(ownPermissionsProjectIds())->toBe([])
        ->and(WorkOrderVisibilityScope::seesEveryWorkOrder($actor))->toBeFalse();
    $this->getJson("/api/work-orders/{$project->id}")->assertForbidden();
});

it('shows a project commessa to its Responsabili and Partecipanti only', function () {
    $supervised = typedWorkOrder(WorkOrderType::Project);
    $participated = typedWorkOrder(WorkOrderType::Project);
    $foreign = typedWorkOrder(WorkOrderType::Project);
    $actor = ownPermissionsActor('work-orders.viewAll');
    $supervised->supervisors()->attach($actor->id);
    $participated->participants()->attach($actor->id, ['position' => 1]);
    Sanctum::actingAs($actor);

    expect(ownPermissionsProjectIds())->toEqualCanonicalizing([$supervised->id, $participated->id]);
    $this->getJson("/api/work-orders/{$participated->id}")->assertOk();
    $this->getJson("/api/work-orders/{$foreign->id}")->assertForbidden();
});

it('shows every project commessa, and no processing one beyond the team, with project-work-orders.viewAll', function () {
    $project = typedWorkOrder(WorkOrderType::Project);
    $processing = typedWorkOrder(WorkOrderType::Processing);
    Sanctum::actingAs(ownPermissionsActor('project-work-orders.viewAll'));

    expect(ownPermissionsProjectIds())->toBe([$project->id]);
    $this->getJson("/api/work-orders/{$project->id}")->assertOk();
    $this->getJson("/api/work-orders/{$processing->id}")->assertForbidden();
});

it('reads the notes of a project commessa only through its team or project-work-orders.viewAll', function () {
    $project = typedWorkOrder(WorkOrderType::Project);
    $member = ownPermissionsActor();
    $project->supervisors()->attach($member->id);
    $commesseViewAll = ownPermissionsActor('work-orders.viewAll');
    $projectViewAll = ownPermissionsActor('project-work-orders.viewAll');

    expect(app(WorkOrderNotable::class)->readersQuery($project)->pluck('id')->all())
        ->toContain($member->id, $projectViewAll->id)
        ->not->toContain($commesseViewAll->id);
});

it('creates a project commessa from an offer only with project-work-orders.create', function () {
    $quote = Quote::factory()->create();
    $payload = [...workOrderRequiredFields(), 'quote_id' => $quote->id, 'title' => 'Progetto', 'type' => 'project'];

    Sanctum::actingAs(ownPermissionsActor('work-orders.create'));
    $this->postJson('/api/work-orders', $payload)->assertForbidden();

    Sanctum::actingAs(ownPermissionsActor('project-work-orders.create'));
    $this->postJson('/api/work-orders', $payload)->assertCreated();
    $this->postJson('/api/work-orders', [...$payload, 'type' => 'processing'])->assertForbidden();
    $this->getJson('/api/work-orders/next-code')->assertOk();
});

it('turns a commessa into a project one, or back, only with project-work-orders.create', function () {
    $workOrder = typedWorkOrder(WorkOrderType::Processing);
    $permissions = ['work-orders.update', 'work-orders.viewAll'];

    Sanctum::actingAs(ownPermissionsActor(...$permissions));
    $this->patchJson("/api/work-orders/{$workOrder->id}", ['type' => 'project'])->assertForbidden();
    $this->patchJson("/api/work-orders/{$workOrder->id}", ['type' => 'processing', 'title' => 'Stesso tipo'])->assertOk();

    Sanctum::actingAs(ownPermissionsActor(...[...$permissions, 'project-work-orders.create', 'project-work-orders.viewAll']));
    $this->patchJson("/api/work-orders/{$workOrder->id}", ['type' => 'project'])->assertOk();

    expect($workOrder->fresh()->type)->toBe(WorkOrderType::Project);
});

// REQUIREMENT CHANGED (user decision 2026-12-17): for now create also goes to
// every role that creates or edits Commesse.
it('aligns the roles: create to admin, HR, super-admin and Commesse writers only, viewAll to nobody, re-runnable', function () {
    $roles = collect([...ProjectWorkOrderPermissionsAlignmentSeeder::CREATOR_ROLES, 'reparto-iso', 'reparto-apl', 'reparto-gare', 'reparto-soa'])
        ->mapWithKeys(fn (string $name): array => [$name => Role::findOrCreate($name, 'web')]);
    $create = Permission::findOrCreate('project-work-orders.create', 'web');
    $viewAll = Permission::findOrCreate('project-work-orders.viewAll', 'web');
    $roles['reparto-iso']->givePermissionTo([$create, $viewAll]);
    $roles['reparto-apl']->givePermissionTo(Permission::findOrCreate('work-orders.create', 'web'));
    $roles['reparto-gare']->givePermissionTo(Permission::findOrCreate('work-orders.update', 'web'));
    $roles['reparto-soa']->givePermissionTo(Permission::findOrCreate('work-orders.view', 'web'));
    $direct = ownPermissionsActor('project-work-orders.create', 'project-work-orders.viewAll');

    $this->seed(ProjectWorkOrderPermissionsAlignmentSeeder::class);
    $this->seed(ProjectWorkOrderPermissionsAlignmentSeeder::class);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    expect($create->roles()->pluck('name')->all())->toEqualCanonicalizing(['admin', 'reparto-hr', 'reparto-hr-senior', 'super-admin', 'reparto-apl', 'reparto-gare'])
        ->and($viewAll->roles()->count())->toBe(0)
        ->and($direct->fresh()->getDirectPermissions()->pluck('name')->all())->not->toContain('project-work-orders.create', 'project-work-orders.viewAll');
});
