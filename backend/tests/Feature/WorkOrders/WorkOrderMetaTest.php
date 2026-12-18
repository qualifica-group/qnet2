<?php

use App\Models\Role;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

it('403 without work-orders.viewAny', function () {
    $actor = workOrderUserWith([]);
    Sanctum::actingAs($actor);

    $this->getJson('/api/meta/work-orders')->assertForbidden();
});

it('200: field catalogue is in the frozen data_contract order, status is absent (AC-052)', function () {
    $actor = workOrderUserWith(['viewAny', 'create']);
    Sanctum::actingAs($actor);

    $response = $this->getJson('/api/meta/work-orders')
        ->assertOk()
        ->assertJsonPath('success', true);

    // Spec 0098 appends `attribute_values`, spec 0124 appends
    // `task_template_id` after it — both a new field joining the resource,
    // so this expectation is updated to match, not tampered with. Spec 0322
    // appends `work_order_workflow_status_id` last (REQUIREMENT CHANGED).
    // Spec 0431 appends the own references of a commessa born without an
    // offer; spec 0438 puts `assignment_date` right after `callback_date`
    // (REQUIREMENT CHANGED).
    $keys = collect($response->json('data.fields'))->pluck('key')->all();
    expect($keys)->toBe(['code', 'quote_id', 'title', 'type', 'start_date', 'supervisor_ids', 'participant_slots', 'callback_date', 'assignment_date', 'description', 'is_force_closed', 'force_close_reason', 'quote_line_ids', 'attribute_values', 'task_template_id', 'work_order_workflow_status_id', 'registry_id', 'company_id', 'company_site_id', 'operational_site_id', 'product_lines', 'product_ids'])
        ->and($keys)->not->toContain('status');

    $fields = collect($response->json('data.fields'))->keyBy('key');
    // Spec 0215: an empty title is the automatic one, so it is no longer mandatory.
    expect($fields['title']['mandatory'])->toBeFalse()
        ->and($fields['type']['mandatory'])->toBeTrue()
        // Spec 0096, D-6: NOT NULL column, hence mandatory — but plainly
        // editable after create, unlike code/quote_id. REQUIREMENT CHANGED
        // (user decision 2026-10-20): the responsabili are optional.
        ->and($fields['start_date']['mandatory'])->toBeTrue()
        ->and($fields['supervisor_ids']['mandatory'])->toBeFalse()
        ->and($fields['participant_slots']['mandatory'])->toBeFalse()
        ->and($fields['code']['mandatory'])->toBeFalse();
});

it('200: code/quote_id are editable only in create context, readonly once a model exists (AC-052)', function () {
    $actor = workOrderUserWith(['viewAny', 'create', 'view', 'update']);
    Sanctum::actingAs($actor);

    $this->getJson('/api/meta/work-orders')
        ->assertOk()
        ->assertJsonPath('permissions.fields.code.editable', true)
        ->assertJsonPath('permissions.fields.quote_id.editable', true);

    $target = WorkOrder::factory()->create();

    $this->getJson("/api/work-orders/{$target->id}")
        ->assertOk()
        ->assertJsonPath('permissions.fields.code.editable', false)
        ->assertJsonPath('permissions.fields.code.readonly', true)
        ->assertJsonPath('permissions.fields.quote_id.editable', false)
        ->assertJsonPath('permissions.fields.quote_id.readonly', true);
});

it('create context: project-work-orders.create alone makes the form fields editable', function () {
    // The "Nuova commessa di progetto" form reads this same meta: without
    // work-orders.create every field came back readonly and nothing could be typed.
    $actor = workOrderUserWith(['viewAny']);
    $actor->givePermissionTo(Permission::findOrCreate('project-work-orders.create', 'web'));
    Sanctum::actingAs($actor);

    $this->getJson('/api/meta/work-orders')
        ->assertOk()
        ->assertJsonPath('permissions.fields.title.editable', true)
        ->assertJsonPath('permissions.fields.start_date.editable', true)
        ->assertJsonPath('permissions.fields.registry_id.editable', true)
        ->assertJsonPath('permissions.fields.product_lines.editable', true);
});

it('create context: without any create permission the form fields stay readonly', function () {
    $actor = workOrderUserWith(['viewAny']);
    Sanctum::actingAs($actor);

    $this->getJson('/api/meta/work-orders')
        ->assertOk()
        ->assertJsonPath('permissions.fields.title.editable', false)
        ->assertJsonPath('permissions.fields.registry_id.editable', false);
});

it('a restrictive DB row on the non-mandatory `description` field makes it readonly, and 422 if modified (AC-052)', function () {
    // `viewAll` lifts the membership scoping (user directive 2026-09-02):
    // this test is about the field-permission matrix, not about who may see
    // a commessa.
    foreach (['viewAny', 'view', 'update', 'viewAll'] as $ability) {
        Permission::findOrCreate("work-orders.{$ability}");
    }

    $role = Role::create(['name' => 'work-order-description-locked']);
    $role->givePermissionTo(['work-orders.view', 'work-orders.update', 'work-orders.viewAll']);
    $role->fieldPermissions()->create([
        'resource' => 'work-orders',
        'field' => 'description',
        'visible' => true,
        'editable' => false,
        'required' => false,
    ]);

    $actor = User::factory()->create();
    $actor->assignRole($role);

    $target = WorkOrder::factory()->create(['description' => 'Original']);
    Sanctum::actingAs($actor);

    $this->getJson("/api/work-orders/{$target->id}")
        ->assertOk()
        ->assertJsonPath('permissions.fields.description.editable', false);

    $this->patchJson("/api/work-orders/{$target->id}", ['description' => 'Changed'])
        ->assertStatus(422)->assertJsonValidationErrors('description');

    $this->assertDatabaseHas('work_orders', ['id' => $target->id, 'description' => 'Original']);
});

it('a restrictive DB row on the mandatory `type` field is ignored (mandatory bypass), write succeeds (AC-052)', function () {
    // `viewAll` lifts the membership scoping (user directive 2026-09-02):
    // this test is about the field-permission matrix, not about who may see
    // a commessa.
    foreach (['viewAny', 'view', 'update', 'viewAll'] as $ability) {
        Permission::findOrCreate("work-orders.{$ability}");
    }

    $role = Role::create(['name' => 'work-order-type-locked']);
    // REQUIREMENT CHANGED (2026-12-09): turning a commessa into a project one needs project-work-orders.create.
    $role->givePermissionTo(['work-orders.view', 'work-orders.update', 'work-orders.viewAll', Permission::findOrCreate('project-work-orders.create')]);
    $role->fieldPermissions()->create([
        'resource' => 'work-orders',
        'field' => 'type',
        'visible' => true,
        'editable' => false,
        'required' => false,
    ]);

    $actor = User::factory()->create();
    $actor->assignRole($role);

    $target = WorkOrder::factory()->create(['type' => 'processing']);
    Sanctum::actingAs($actor);

    $this->getJson("/api/work-orders/{$target->id}")
        ->assertOk()
        ->assertJsonPath('permissions.fields.type.editable', true);

    $this->patchJson("/api/work-orders/{$target->id}", ['type' => 'project'])
        ->assertOk()
        ->assertJsonPath('data.type', 'project');
});

it('permissions.actions maps delete/export/import to the resource permissions', function () {
    $actor = workOrderUserWith(['viewAny', 'export']);
    Sanctum::actingAs($actor);

    $this->getJson('/api/meta/work-orders')
        ->assertOk()
        ->assertJsonPath('permissions.actions.delete', false)
        ->assertJsonPath('permissions.actions.export', true)
        ->assertJsonPath('permissions.actions.import', false);
});
