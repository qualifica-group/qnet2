<?php

use App\Models\Contact;
use App\Models\Opportunity;
use App\Models\PersonalData;
use App\Models\Quote;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;

// User request 2026-11-30: the work panel's client section links referents to
// the request's client (`client_referent_ids`), the same `referent_registry`
// links the Registries form edits. A referent linked in the same save frees its
// phone for the client's card (IdentityUniquenessScope::phoneSharingOwners).

uses(RefreshDatabase::class);

const CLIENT_REFERENT_PHONE = '3337654321';

function clientReferentsEditor(): User
{
    foreach (['viewAny', 'view', 'update', 'viewAll'] as $ability) {
        Permission::findOrCreate("request-management.{$ability}");
    }

    $actor = User::factory()->create();
    $actor->givePermissionTo(['request-management.viewAny', 'request-management.update']);

    return $actor;
}

function clientReferentsRequest(User $operator): Quote
{
    $registry = Registry::factory()->withPersonalData(fn ($card) => $card->company())->create();
    $opportunity = Opportunity::factory()->create(['registry_id' => $registry->id]);
    $opportunity->managers()->sync([$operator->id => ['position' => 2]]);

    return Quote::factory()->for($opportunity)->create(['operator_id' => $operator->id]);
}

function clientReferentsRegistry(Quote $quote): Registry
{
    return $quote->opportunity->registry->fresh();
}

function clientReferentWithPhone(string $phone): Referent
{
    $referent = Referent::factory()->create();
    $card = PersonalData::factory()->individual()->for($referent, 'personable')->create();
    Contact::factory()->create([
        'contactable_type' => 'personal_data',
        'contactable_id' => $card->id,
        'type' => 'phone',
        'value' => $phone,
    ]);

    return $referent;
}

it('links the submitted referents to the client and elects the principale', function () {
    $actor = clientReferentsEditor();
    $quote = clientReferentsRequest($actor);
    [$first, $second] = Referent::factory()->count(2)->create();
    Sanctum::actingAs($actor);

    $this->patchJson("/api/request-management/{$quote->id}", [
        'client_referent_ids' => [$first->id, $second->id],
    ])->assertOk()
        ->assertJsonPath('data.client_referents.0.id', $first->id)
        ->assertJsonPath('data.client_referents.1.id', $second->id);

    $registry = clientReferentsRegistry($quote);
    expect($registry->referents()->pluck('referents.id')->all())->toBe([$first->id, $second->id])
        ->and($registry->primary_referent_id)->toBe($first->id)
        ->and($registry->secondary_referent_id)->toBe($second->id);
});

it('an empty list unlinks every referent and clears the roles', function () {
    $actor = clientReferentsEditor();
    $quote = clientReferentsRequest($actor);
    $referent = Referent::factory()->create();
    $registry = clientReferentsRegistry($quote);
    $registry->referents()->attach($referent->id);
    $registry->forceFill(['primary_referent_id' => $referent->id])->save();
    Sanctum::actingAs($actor);

    $this->patchJson("/api/request-management/{$quote->id}", ['client_referent_ids' => []])
        ->assertOk()
        ->assertJsonPath('data.client_referents', []);

    $registry = clientReferentsRegistry($quote);
    expect($registry->referents()->count())->toBe(0)
        ->and($registry->primary_referent_id)->toBeNull();
});

it('leaves the links untouched when the key is absent', function () {
    $actor = clientReferentsEditor();
    $quote = clientReferentsRequest($actor);
    $referent = Referent::factory()->create();
    clientReferentsRegistry($quote)->referents()->attach($referent->id);
    Sanctum::actingAs($actor);

    $this->patchJson("/api/request-management/{$quote->id}", ['general_notes' => 'nota'])
        ->assertOk()
        ->assertJsonPath('data.client_referents.0.id', $referent->id);

    expect(clientReferentsRegistry($quote)->referents()->count())->toBe(1);
});

it('accepts the phone of a referent linked in the same save', function () {
    $actor = clientReferentsEditor();
    $quote = clientReferentsRequest($actor);
    $referent = clientReferentWithPhone(CLIENT_REFERENT_PHONE);
    // The referent already works for another company: linking it here is allowed.
    Registry::factory()->create()->referents()->attach($referent->id);
    Sanctum::actingAs($actor);

    $this->patchJson("/api/request-management/{$quote->id}", [
        'client_referent_ids' => [$referent->id],
        'client_contacts' => [['type' => 'phone', 'value' => '333 765 4321']],
    ])->assertOk();

    $card = clientReferentsRegistry($quote)->personalData;
    expect($card->contacts()->where('type', 'phone')->count())->toBe(1);
});

it('still refuses the referent phone while the referent is not linked to the client', function () {
    $actor = clientReferentsEditor();
    $quote = clientReferentsRequest($actor);
    clientReferentWithPhone(CLIENT_REFERENT_PHONE);
    Sanctum::actingAs($actor);

    $this->patchJson("/api/request-management/{$quote->id}", [
        'client_contacts' => [['type' => 'phone', 'value' => CLIENT_REFERENT_PHONE]],
    ])->assertStatus(422)->assertJsonValidationErrors(['client_contacts.0.value' => 'already assigned']);
});

it('rolls the links back when the rest of the save fails', function () {
    $actor = clientReferentsEditor();
    $quote = clientReferentsRequest($actor);
    $referent = Referent::factory()->create();
    // A phone held by a card the new link does not cover.
    $other = clientReferentWithPhone(CLIENT_REFERENT_PHONE);
    Sanctum::actingAs($actor);

    $this->patchJson("/api/request-management/{$quote->id}", [
        'client_referent_ids' => [$referent->id],
        'client_contacts' => [['type' => 'phone', 'value' => CLIENT_REFERENT_PHONE]],
    ])->assertStatus(422);

    expect(clientReferentsRegistry($quote)->referents()->count())->toBe(0)
        ->and($other->registries()->count())->toBe(0);
});

it('records the link change in the request activity', function () {
    $actor = clientReferentsEditor();
    $quote = clientReferentsRequest($actor);
    $referent = Referent::factory()->create();
    Sanctum::actingAs($actor);

    $this->patchJson("/api/request-management/{$quote->id}", ['client_referent_ids' => [$referent->id]])->assertOk();

    $activity = Activity::query()
        ->where('subject_type', $quote->opportunity->getMorphClass())
        ->where('subject_id', $quote->opportunity->id)
        ->where('description', 'Request management work update')
        ->sole();

    expect($activity->properties->get('attributes'))->toBe(['client_referent_ids' => [$referent->id]])
        ->and($activity->properties->get('old'))->toBe(['client_referent_ids' => []]);
});

it('refuses an unknown referent (422)', function () {
    $actor = clientReferentsEditor();
    $quote = clientReferentsRequest($actor);
    Sanctum::actingAs($actor);

    $this->patchJson("/api/request-management/{$quote->id}", ['client_referent_ids' => [999999]])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['client_referent_ids.0']);
});

it('refuses the referents alongside a change of client (422)', function () {
    $actor = clientReferentsEditor();
    $quote = clientReferentsRequest($actor);
    $referent = Referent::factory()->create();
    $otherClient = Registry::factory()->withPersonalData(fn ($card) => $card->company())->create();
    Sanctum::actingAs($actor);

    $this->patchJson("/api/request-management/{$quote->id}", [
        'registry_id' => $otherClient->id,
        'client_referent_ids' => [$referent->id],
    ])->assertStatus(422)->assertJsonValidationErrors(['client_referent_ids']);

    expect(clientReferentsRegistry($quote)->referents()->count())->toBe(0);
});

it('forbids the link to an actor without the update permission (403)', function () {
    Permission::findOrCreate('request-management.viewAny');
    $actor = User::factory()->create();
    $actor->givePermissionTo('request-management.viewAny');
    $quote = clientReferentsRequest($actor);
    $referent = Referent::factory()->create();
    Sanctum::actingAs($actor);

    $this->patchJson("/api/request-management/{$quote->id}", ['client_referent_ids' => [$referent->id]])
        ->assertForbidden();

    expect(clientReferentsRegistry($quote)->referents()->count())->toBe(0);
});
