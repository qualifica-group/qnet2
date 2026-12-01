<?php

use App\Models\Campaign;
use App\Models\Lead;
use App\Models\Referent;
use App\Models\Registry;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

/**
 * Richiesta utente 2026-11-30: a lead's Operatore linked to a Referent makes
 * that Referent the Commerciale of the lead's anagrafica, through every write
 * channel, unless the Commerciale was chosen by hand.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    Notification::fake();

    foreach (['viewAny', 'view', 'create', 'update'] as $ability) {
        Permission::findOrCreate("leads.{$ability}");
    }

    $this->actor = User::factory()->create();
    $this->actor->givePermissionTo(['leads.viewAny', 'leads.view', 'leads.create', 'leads.update']);
    Sanctum::actingAs($this->actor);
});

/**
 * @return array{0: User, 1: Referent}
 */
function commercialOperator(): array
{
    $operator = User::factory()->create();

    return [$operator, Referent::factory()->create(['user_id' => $operator->id, 'contact_scope' => 'internal'])];
}

it('create: the operator linked to a referent becomes the Commerciale of the anagrafica', function () {
    [$operator, $referent] = commercialOperator();
    $registry = Registry::factory()->create(['commercial_id' => null]);

    $this->postJson('/api/leads', [
        'registry_id' => $registry->id,
        'campaign_id' => Campaign::factory()->create()->id,
        'source_id' => Source::factory()->create()->id,
        'operator_id' => $operator->id,
    ])->assertCreated();

    expect($registry->fresh()->commercial_id)->toBe($referent->id);
});

it('the lead form: an operator assigned later sets the Commerciale, logged on the anagrafica', function () {
    [$operator, $referent] = commercialOperator();
    $lead = Lead::factory()->create(['operator_id' => null]);

    $this->patchJson("/api/leads/{$lead->id}", ['operator_id' => $operator->id])->assertOk();

    $registry = $lead->registry()->first();
    expect($registry->commercial_id)->toBe($referent->id)
        ->and($registry->activities()->latest('id')->first()?->properties['attributes']['commercial_id'] ?? null)->toBe($referent->id);
});

it('the grid cell: the inline edit of the Operatore sets the Commerciale', function () {
    [$operator, $referent] = commercialOperator();
    $lead = Lead::factory()->create(['operator_id' => null]);

    $this->patchJson("/api/tables/leads/rows/{$lead->id}", ['column' => 'operator', 'value' => $operator->id])->assertOk();

    expect($lead->registry()->first()->commercial_id)->toBe($referent->id);
});

it('the bulk assignment: every anagrafica takes the operator referent as Commerciale', function () {
    [$operator, $referent] = commercialOperator();
    $first = Lead::factory()->create(['operator_id' => null]);
    $second = Lead::factory()->create(['operator_id' => null]);

    $this->postJson('/api/leads/assign-operators', [
        'lead_ids' => [$first->id, $second->id],
        'mode' => 'single',
        'operator_id' => $operator->id,
    ])->assertOk();

    expect($first->registry()->first()->commercial_id)->toBe($referent->id)
        ->and($second->registry()->first()->commercial_id)->toBe($referent->id);
});

it('a reassignment moves the Commerciale only while it is still the previous operator referent', function () {
    [$previous, $previousReferent] = commercialOperator();
    [$next, $nextReferent] = commercialOperator();
    $byHand = Referent::factory()->create();
    $following = Lead::factory()->create(['operator_id' => $previous->id]);
    $chosenByHand = Lead::factory()->create(['operator_id' => $previous->id]);
    $following->registry()->first()->update(['commercial_id' => $previousReferent->id]);
    $chosenByHand->registry()->first()->update(['commercial_id' => $byHand->id]);

    $this->patchJson("/api/leads/{$following->id}", ['operator_id' => $next->id])->assertOk();
    $this->patchJson("/api/leads/{$chosenByHand->id}", ['operator_id' => $next->id])->assertOk();

    expect($following->registry()->first()->commercial_id)->toBe($nextReferent->id)
        ->and($chosenByHand->registry()->first()->commercial_id)->toBe($byHand->id);
});

it('an operator with no linked referent, or a cleared operator, leaves the Commerciale alone', function () {
    [$operator, $referent] = commercialOperator();
    $unlinked = User::factory()->create();
    $withoutReferent = Lead::factory()->create(['operator_id' => null]);
    $cleared = Lead::factory()->create(['operator_id' => $operator->id]);

    $this->patchJson("/api/leads/{$withoutReferent->id}", ['operator_id' => $unlinked->id])->assertOk();
    $this->patchJson("/api/leads/{$cleared->id}", ['operator_id' => null])->assertOk();

    expect($withoutReferent->registry()->first()->commercial_id)->toBeNull()
        ->and($cleared->registry()->first()->commercial_id)->toBe($referent->id);
});
