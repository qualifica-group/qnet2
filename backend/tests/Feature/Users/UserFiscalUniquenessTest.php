<?php

use App\Models\PersonalData;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

// User directive 2026-12-21: codice fiscale and partita IVA are unique PER
// MODULE. Two users cannot share one, on every surface that writes a user card
// (user create, user update, own profile), while an anagrafica or a referente
// may carry the same value.

uses(RefreshDatabase::class);

const USER_FISCAL_TAX_CODE = 'RSSMRA80A01H501U';

function userFiscalActor(): User
{
    foreach (['create', 'update'] as $ability) {
        Permission::findOrCreate("users.{$ability}");
    }

    $actor = User::factory()->create();
    $actor->givePermissionTo(['users.create', 'users.update']);

    return $actor;
}

/** @return array<string, mixed> */
function userFiscalCard(): array
{
    return [
        'type' => 'individual',
        'first_name' => 'Mario',
        'last_name' => 'Rossi',
        'tax_code' => USER_FISCAL_TAX_CODE,
    ];
}

/** @return array<string, mixed> */
function userFiscalCreatePayload(): array
{
    return [
        'email' => 'mario.rossi@example.test',
        'locale' => 'it',
        'employment' => ['covers_all_product_categories' => true, 'business_function_ids' => [membershipFunctionId()]],
        'personal_data' => userFiscalCard(),
    ];
}

function holdUserFiscalTaxCode(User|Registry|Referent $owner): void
{
    PersonalData::factory()->individual()->for($owner, 'personable')->create(['tax_code' => USER_FISCAL_TAX_CODE]);
}

it('create: 422 when another user holds the tax code', function () {
    holdUserFiscalTaxCode(User::factory()->create());
    Sanctum::actingAs(userFiscalActor());

    $this->postJson('/api/users', userFiscalCreatePayload())
        ->assertStatus(422)
        ->assertJsonValidationErrors(['personal_data.tax_code' => 'already assigned']);
});

it('create: 201 when only an anagrafica and a referente hold the tax code', function () {
    holdUserFiscalTaxCode(Registry::factory()->create());
    holdUserFiscalTaxCode(Referent::factory()->create());
    Sanctum::actingAs(userFiscalActor());

    $this->postJson('/api/users', userFiscalCreatePayload())->assertCreated();
});

it('update: 422 when another user holds the tax code, 200 when it is the user own one', function () {
    $holder = User::factory()->create();
    holdUserFiscalTaxCode($holder);
    $other = User::factory()->create();
    Sanctum::actingAs(userFiscalActor());

    $this->patchJson("/api/users/{$other->id}", ['personal_data' => userFiscalCard()])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['personal_data.tax_code' => 'already assigned']);
    $this->patchJson("/api/users/{$holder->id}", ['personal_data' => userFiscalCard()])->assertOk();
});

it('own profile: 422 when another user holds the tax code, 200 when it is the own one', function () {
    $holder = User::factory()->create();
    holdUserFiscalTaxCode($holder);

    Sanctum::actingAs(User::factory()->create());
    $this->patchJson('/api/auth/me', ['personal_data' => userFiscalCard()])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['personal_data.tax_code' => 'already assigned']);

    Sanctum::actingAs($holder);
    $this->patchJson('/api/auth/me', ['personal_data' => userFiscalCard()])->assertOk();
});
