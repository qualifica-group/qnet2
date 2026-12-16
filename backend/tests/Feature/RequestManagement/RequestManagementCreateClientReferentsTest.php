<?php

use App\Models\Contact;
use App\Models\Opportunity;
use App\Models\PersonalData;
use App\Models\Referent;
use App\Models\Registry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

// POST /api/request-management, new-client branch (support request
// 2026-12-16): the new client can be born linked to existing referents, as on
// the anagrafica form. A number the company shares with one of THOSE
// referents is no duplicate (user directive 2026-11-11); the same number held
// by a referent left unlinked still is.

uses(RefreshDatabase::class);

/**
 * A new company whose only phone is $phone, linked to $referentIds when given.
 *
 * @param  array<int, int>|null  $referentIds
 * @return array<string, mixed>
 */
function newCompanyWithReferentsPayload(string $phone, ?array $referentIds): array
{
    return array_merge([
        'client_identity' => ['type' => 'company', 'company_name' => 'Acme Srl'],
        'client_contacts' => [['type' => 'phone', 'value' => $phone, 'is_primary' => true]],
        'product_lines' => oneProductLine(),
        'source_id' => aSourceId(),
    ], $referentIds === null ? [] : ['client_referent_ids' => $referentIds]);
}

function referentWithPhone(string $phone): Referent
{
    $referent = Referent::factory()->create();
    $card = PersonalData::factory()->individual()->for($referent, 'personable')->create();
    Contact::factory()->phone()->for($card, 'contactable')->create(['value' => $phone]);

    return $referent;
}

it('accepts the phone of a referent linked in the same save and links it as principale (201)', function () {
    $actor = requestManagementCreatorWith(['create']);
    $referent = referentWithPhone('+39 333 1234567');
    $second = Referent::factory()->create();
    Opportunity::factory()->create();
    Sanctum::actingAs($actor);

    $this->postJson('/api/request-management', newCompanyWithReferentsPayload('333 1234-567', [$referent->id, $second->id]))
        ->assertCreated();

    $registry = Registry::query()->where('name', 'Acme Srl')->sole();
    expect($registry->referents()->pluck('referents.id')->all())->toEqualCanonicalizing([$referent->id, $second->id])
        ->and($registry->primary_referent_id)->toBe($referent->id)
        ->and($registry->secondary_referent_id)->toBe($second->id);
});

it('still refuses the phone of a referent the client is not linked to (422)', function () {
    $actor = requestManagementCreatorWith(['create']);
    referentWithPhone('3331234567');
    $other = Referent::factory()->create();
    Sanctum::actingAs($actor);

    $this->postJson('/api/request-management', newCompanyWithReferentsPayload('3331234567', [$other->id]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['client_contacts.0.value']);

    expect(Registry::query()->where('name', 'Acme Srl')->exists())->toBeFalse();
});

// REQUIREMENT CHANGED (support request 2026-12-16, user go-ahead): the linked
// referent's number is free even when another company already holds it.
it('accepts the linked referent phone that another anagrafica also holds (201)', function () {
    $actor = requestManagementCreatorWith(['create']);
    $referent = referentWithPhone('3331234567');
    $company = PersonalData::factory()->company()->for(Registry::factory()->create(), 'personable')->create();
    Contact::factory()->phone()->for($company, 'contactable')->create(['value' => '3331234567']);
    Opportunity::factory()->create();
    Sanctum::actingAs($actor);

    $this->postJson('/api/request-management', newCompanyWithReferentsPayload('3331234567', [$referent->id]))
        ->assertCreated();
});

it('still refuses a phone another anagrafica holds when the linked referent does not (422)', function () {
    $actor = requestManagementCreatorWith(['create']);
    $referent = referentWithPhone('3330000001');
    $company = PersonalData::factory()->company()->for(Registry::factory()->create(), 'personable')->create();
    Contact::factory()->phone()->for($company, 'contactable')->create(['value' => '3331234567']);
    Sanctum::actingAs($actor);

    $this->postJson('/api/request-management', newCompanyWithReferentsPayload('3331234567', [$referent->id]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['client_contacts.0.value']);
});

it('refuses client_referent_ids on the existing-registry branch (422)', function () {
    $actor = requestManagementCreatorWith(['create']);
    $registry = Registry::factory()->create();
    Sanctum::actingAs($actor);

    $this->postJson('/api/request-management', [
        'registry_id' => $registry->id,
        'client_referent_ids' => [Referent::factory()->create()->id],
        'product_lines' => oneProductLine(),
        'source_id' => aSourceId(),
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['client_referent_ids']);
});

it('refuses a referent id that does not exist (422)', function () {
    $actor = requestManagementCreatorWith(['create']);
    Sanctum::actingAs($actor);

    $this->postJson('/api/request-management', newCompanyWithReferentsPayload('3331234567', [999999]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['client_referent_ids.0']);
});

it('refuses the creation to an actor without request-management.create (403)', function () {
    $actor = requestManagementCreatorWith([]);
    $referent = referentWithPhone('3331234567');
    Sanctum::actingAs($actor);

    $this->postJson('/api/request-management', newCompanyWithReferentsPayload('3331234567', [$referent->id]))
        ->assertForbidden();
});
