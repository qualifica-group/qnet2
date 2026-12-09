<?php

use App\Models\EmploymentProfile;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\QuoteWorkflowStatus;
use App\Models\User;
use App\Models\WorkOrder;
use App\RequestManagement\RequestManagementNotable;
use App\RequestManagement\RequestModule;
use App\Services\Opportunities\OpportunityVisibilityScope;
use App\Services\Quotes\QuoteVisibilityScope;
use App\Services\RequestManagement\RequestManagementScope;
use App\Services\WorkOrders\WorkOrderVisibilityScope;
use App\Support\ManagerPositions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

/*
| Spec 0446: `{module}.viewTeam` opens, read-only and in union with the other
| tiers, the records on whose team one of the actor's sottoposti in the org
| chart sits (direct or indirect, deactivated included).
*/

uses(RefreshDatabase::class);

dataset('team visibility modules', ['opportunities', 'quotes', 'work-orders', 'request-management', 'enrollee-management']);

/**
 * @param  array<int, string>  $abilities
 */
function orgTeamActor(string $resource, array $abilities = ['viewAny', 'view', 'viewTeam']): User
{
    foreach (['viewAny', 'view', 'viewAll', 'viewTeam', 'update'] as $ability) {
        Permission::findOrCreate("{$resource}.{$ability}", 'web');
    }

    return User::factory()->create()->givePermissionTo(
        array_map(static fn (string $ability): string => "{$resource}.{$ability}", $abilities),
    );
}

function orgTeamReportsTo(User $subordinate, User $manager): User
{
    $profile = EmploymentProfile::query()->where('user_id', $subordinate->id)->first()
        ?? EmploymentProfile::factory()->create(['user_id' => $subordinate->id]);
    $profile->reportsTo()->attach($manager->id);

    return $subordinate;
}

/** A record of $resource with $member on its team (Gestore account / Partecipante). */
function orgTeamRecord(string $resource, User $member): Opportunity|Quote|WorkOrder
{
    return match ($resource) {
        'opportunities' => tap(Opportunity::factory()->create(), fn (Opportunity $opportunity) => $opportunity->managers()->attach($member->id, ['position' => 1])),
        'work-orders' => tap(WorkOrder::factory()->create(), fn (WorkOrder $workOrder) => $workOrder->participants()->attach($member->id, ['position' => 1])),
        default => tap(orgTeamQuote(), fn (Quote $quote) => $quote->managers()->attach($member->id, ['position' => ManagerPositions::OPERATOR + 1])),
    };
}

/**
 * @param  array<string, mixed>  $attributes
 */
function orgTeamQuote(string $systemKey = 'validated', array $attributes = []): Quote
{
    $statusId = QuoteWorkflowStatus::query()->whereNull('quote_workflow_id')->where('system_key', $systemKey)->value('id')
        ?? QuoteWorkflowStatus::factory()->global()->system($systemKey)->create()->id;

    return Quote::factory()->create([...$attributes, 'quote_workflow_status_id' => $statusId]);
}

/**
 * @return array<int, int>
 */
function orgTeamRowIds(string $resource): array
{
    return collect(test()->postJson("/api/tables/{$resource}/rows", ['startRow' => 0, 'endRow' => 50])->assertOk()->json('items'))
        ->pluck('id')->sort()->values()->all();
}

it('lists and opens the records of a direct, indirect or deactivated sottoposto (AC-001)', function (string $resource) {
    $actor = orgTeamActor($resource);
    $direct = orgTeamReportsTo(User::factory()->create(), $actor);
    $indirect = orgTeamReportsTo(User::factory()->create(), $direct);
    $deactivated = orgTeamReportsTo(User::factory()->create(['is_active' => false]), $actor);
    $records = [orgTeamRecord($resource, $direct), orgTeamRecord($resource, $indirect), orgTeamRecord($resource, $deactivated)];
    $foreign = orgTeamRecord($resource, User::factory()->create());
    Sanctum::actingAs($actor);

    expect(orgTeamRowIds($resource))->toBe(collect($records)->pluck('id')->sort()->values()->all());
    $this->getJson("/api/{$resource}/{$records[1]->id}")->assertOk();
    $this->getJson("/api/{$resource}/{$foreign->id}")->assertForbidden();
})->with('team visibility modules');

it('without viewTeam the sottoposto record is hidden and 403 (AC-002)', function (string $resource) {
    $actor = orgTeamActor($resource, ['viewAny', 'view']);
    $record = orgTeamRecord($resource, orgTeamReportsTo(User::factory()->create(), $actor));
    Sanctum::actingAs($actor);

    expect(orgTeamRowIds($resource))->toBe([]);
    $this->getJson("/api/{$resource}/{$record->id}")->assertForbidden();
})->with('team visibility modules');

it('only reads downwards: the record of the actor manager stays hidden (AC-003)', function (string $resource) {
    $actor = orgTeamActor($resource);
    $boss = User::factory()->create();
    orgTeamReportsTo($actor, $boss);
    $record = orgTeamRecord($resource, $boss);
    Sanctum::actingAs($actor);

    expect(orgTeamRowIds($resource))->toBe([]);
    $this->getJson("/api/{$resource}/{$record->id}")->assertForbidden();
})->with('team visibility modules');

it('counts the Supervisore and the Operatore of a sottoposto too (D-3)', function () {
    $actor = orgTeamActor('request-management');
    $supervisor = orgTeamReportsTo(User::factory()->create(), $actor);
    $operator = orgTeamReportsTo(User::factory()->create(), $actor);
    $bySupervisor = orgTeamQuote(attributes: ['supervisor_id' => $supervisor->id]);
    $byOperator = orgTeamQuote(attributes: ['operator_id' => $operator->id]);
    orgTeamQuote();
    Sanctum::actingAs($actor);

    expect(orgTeamRowIds('request-management'))->toBe(collect([$bySupervisor->id, $byOperator->id])->sort()->values()->all());
});

it('grants no write (AC-004)', function () {
    $actor = orgTeamActor('work-orders');
    $workOrder = orgTeamRecord('work-orders', orgTeamReportsTo(User::factory()->create(), $actor));
    Sanctum::actingAs($actor);

    $this->getJson("/api/work-orders/{$workOrder->id}")->assertOk();
    $this->patchJson("/api/work-orders/{$workOrder->id}", ['title' => 'x'])->assertForbidden();
});

it('keeps the union inside a pre-scoped query (AC-004)', function () {
    $actor = orgTeamActor('request-management');
    $subordinate = orgTeamReportsTo(User::factory()->create(), $actor);
    $mine = orgTeamRecord('request-management', $subordinate);
    $foreign = orgTeamRecord('request-management', User::factory()->create());

    expect(RequestManagementScope::reachesOpportunity($actor, $mine->opportunity_id))->toBeTrue()
        ->and(RequestManagementScope::reachesOpportunity($actor, $foreign->opportunity_id))->toBeFalse();
});

it('Gestione Iscritti keeps its status filter (AC-005)', function () {
    $actor = orgTeamActor('enrollee-management');
    $subordinate = orgTeamReportsTo(User::factory()->create(), $actor);
    $open = orgTeamQuote('open');
    $open->managers()->attach($subordinate->id, ['position' => ManagerPositions::OPERATOR + 1]);
    Sanctum::actingAs($actor);

    expect(orgTeamRowIds('enrollee-management'))->toBe([]);
    $this->getJson("/api/enrollee-management/{$open->id}")->assertForbidden();
});

it('record and query shapes agree with and without loaded relations (AC-006)', function () {
    $actor = orgTeamActor('opportunities');
    $actor->givePermissionTo([
        ...array_map(fn (string $a) => Permission::findOrCreate("quotes.{$a}", 'web'), ['view', 'viewTeam']),
        ...array_map(fn (string $a) => Permission::findOrCreate("work-orders.{$a}", 'web'), ['view', 'viewTeam']),
    ]);
    $subordinate = orgTeamReportsTo(User::factory()->create(), $actor);
    $stranger = User::factory()->create();

    foreach ([[true, $subordinate], [false, $stranger]] as [$expected, $member]) {
        $opportunity = orgTeamRecord('opportunities', $member);
        $quote = orgTeamRecord('quotes', $member);
        $workOrder = orgTeamRecord('work-orders', $member);

        expect(OpportunityVisibilityScope::isVisibleTo($actor, $opportunity->fresh()))->toBe($expected)
            ->and(OpportunityVisibilityScope::isVisibleTo($actor, $opportunity->fresh()->load('managers')))->toBe($expected)
            ->and(QuoteVisibilityScope::isVisibleTo($actor, $quote->fresh()))->toBe($expected)
            ->and(QuoteVisibilityScope::isVisibleTo($actor, $quote->fresh()->load('managers')))->toBe($expected)
            ->and(WorkOrderVisibilityScope::isVisibleTo($actor, $workOrder->fresh()))->toBe($expected)
            ->and(WorkOrderVisibilityScope::isVisibleTo($actor, $workOrder->fresh()->load('supervisors', 'participants')))->toBe($expected);
    }
});

it('changes the cache fingerprint of a viewTeam holder with sottoposti (AC-007)', function () {
    $actor = orgTeamActor('request-management', ['viewAny', 'view']);
    $before = RequestManagementScope::scopeFingerprint($actor, RequestModule::Requests);
    orgTeamReportsTo(User::factory()->create(), $actor);

    expect(RequestManagementScope::scopeFingerprint($actor->fresh(), RequestModule::Requests))->toBe($before);

    $actor->givePermissionTo('request-management.viewTeam');

    expect(RequestManagementScope::scopeFingerprint($actor->fresh(), RequestModule::Requests))->not->toBe($before);
});

it('makes the viewTeam managers of a team member mentionable (AC-008)', function () {
    $manager = orgTeamActor('request-management');
    $plainManager = orgTeamActor('request-management', ['viewAny', 'view']);
    $member = User::factory()->create();
    orgTeamReportsTo($member, $manager);
    orgTeamReportsTo($member, $plainManager);
    $quote = orgTeamRecord('request-management', $member);

    $ids = app(RequestManagementNotable::class)->mentionableUsersQuery($quote->opportunity)->pluck('id')->all();

    expect($ids)->toContain($manager->id)->not->toContain($plainManager->id);
});

it('exposes viewTeam on the five modules of the permission catalogue (AC-009)', function () {
    $this->artisan('permissions:sync')->assertSuccessful();

    foreach (['opportunities', 'quotes', 'work-orders', 'request-management', 'enrollee-management'] as $resource) {
        expect(Permission::query()->where('name', "{$resource}.viewTeam")->exists())->toBeTrue("{$resource}.viewTeam missing");
    }

    expect(Permission::query()->where('name', 'contracts.viewTeam')->exists())->toBeFalse();
});

it('makes the opportunities.viewTeam managers of an opportunity member mentionable (D-5)', function () {
    orgTeamActor('request-management', []);
    $manager = orgTeamActor('opportunities', ['view', 'viewTeam']);
    $plainManager = orgTeamActor('opportunities', ['view']);
    $member = User::factory()->create();
    orgTeamReportsTo($member, $manager);
    orgTeamReportsTo($member, $plainManager);
    $opportunity = orgTeamRecord('opportunities', $member);

    $ids = app(RequestManagementNotable::class)->mentionableUsersQuery($opportunity)->pluck('id')->all();

    expect($ids)->toContain($manager->id)->not->toContain($plainManager->id);
});

it('offers the notes action on the Offerte grid for a sottoposto request (D-5)', function () {
    $actor = orgTeamActor('request-management');
    $actor->givePermissionTo(array_map(fn (string $a) => Permission::findOrCreate("quotes.{$a}", 'web'), ['viewAny', 'view', 'viewAll']));
    $mine = orgTeamRecord('quotes', orgTeamReportsTo(User::factory()->create(), $actor));
    $foreign = orgTeamRecord('quotes', User::factory()->create());
    Sanctum::actingAs($actor);

    $items = collect($this->postJson('/api/tables/quotes/rows', ['startRow' => 0, 'endRow' => 50])->assertOk()->json('items'));

    expect($items->firstWhere('id', $mine->id)['actions'])->toContain('notes')
        ->and($items->firstWhere('id', $foreign->id)['actions'])->not->toContain('notes');
});
