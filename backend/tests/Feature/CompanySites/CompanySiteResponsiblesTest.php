<?php

declare(strict_types=1);

use App\Models\CompanySite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/**
 * Spec 0462 AC-001: the six responsibles of a company site are native fields.
 *
 * @param  array<int, string>  $abilities
 */
function responsiblesSiteActor(array $abilities): User
{
    foreach (['viewAny', 'view', 'create', 'update', 'delete'] as $ability) {
        Permission::findOrCreate("company-sites.{$ability}");
    }

    $user = User::factory()->create();

    foreach ($abilities as $ability) {
        $user->givePermissionTo("company-sites.{$ability}");
    }

    return $user;
}

it('AC-001: creates a site with its responsibles and returns them with their labels', function () {
    Sanctum::actingAs(responsiblesSiteActor(['create', 'view']));
    $manager = User::factory()->create(['name' => 'Anna Venere']);
    $validator = User::factory()->create(['name' => 'Laura Allegretta']);

    $response = $this->postJson('/api/company-sites', [
        'name' => 'Sede Roma',
        'personal_data' => ['type' => 'company', 'company_name' => 'Sede Roma'],
        'responsible_proforma_id' => $manager->id,
        'responsible_validation_contracts_id' => $validator->id,
    ])->assertCreated();

    $response->assertJsonPath('data.responsible_proforma_id', $manager->id)
        ->assertJsonPath('data.responsible_proforma', ['id' => $manager->id, 'label' => 'Anna Venere'])
        ->assertJsonPath('data.responsible_validation_contracts', ['id' => $validator->id, 'label' => 'Laura Allegretta'])
        ->assertJsonPath('data.responsible_rda_id', null)
        ->assertJsonPath('data.responsible_rda', null);

    expect(CompanySite::query()->sole()->responsible_validation_contracts_id)->toBe($validator->id);
});

it('AC-001: a partial update changes only the responsible it sends', function () {
    Sanctum::actingAs(responsiblesSiteActor(['update', 'view']));
    $before = User::factory()->create();
    $after = User::factory()->create(['name' => 'Luca Ponticelli']);
    $site = CompanySite::factory()->create(['responsible_tickets_id' => $before->id, 'accounting_manager_id' => $before->id]);

    $this->patchJson("/api/company-sites/{$site->id}", ['responsible_tickets_id' => $after->id])
        ->assertOk()
        ->assertJsonPath('data.responsible_tickets', ['id' => $after->id, 'label' => 'Luca Ponticelli'])
        ->assertJsonPath('data.accounting_manager_id', $before->id);

    $this->patchJson("/api/company-sites/{$site->id}", ['responsible_tickets_id' => null])->assertOk();

    expect($site->fresh()->responsible_tickets_id)->toBeNull()
        ->and($site->fresh()->accounting_manager_id)->toBe($before->id);
});

it('AC-001: rejects a responsible that is not a user', function () {
    Sanctum::actingAs(responsiblesSiteActor(['update', 'view']));
    $site = CompanySite::factory()->create();

    $this->patchJson("/api/company-sites/{$site->id}", ['responsible_rda_id' => 999999])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('responsible_rda_id');
});

it('AC-001: an actor without the update permission cannot change a responsible', function () {
    Sanctum::actingAs(responsiblesSiteActor(['view']));
    $site = CompanySite::factory()->create();

    $this->patchJson("/api/company-sites/{$site->id}", ['responsible_rda_id' => User::factory()->create()->id])
        ->assertForbidden();

    expect($site->fresh()->responsible_rda_id)->toBeNull();
});

it('AC-001: deleting a user empties the responsible, the site stays', function () {
    $manager = User::factory()->create();
    $site = CompanySite::factory()->create(['accounting_manager_id' => $manager->id]);

    $manager->forceDelete();

    expect($site->fresh()->accounting_manager_id)->toBeNull();
});
