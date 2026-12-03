<?php

use App\Models\Note;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\User;
use App\Notifications\NoteMentionNotification;
use App\Support\ManagerPositions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Mentions outside a request (spec 0441)
|--------------------------------------------------------------------------
|
| A reader of a request's notes mentions a colleague who cannot see it: the
| note's Offerta takes them as Gestore Account (never on the Operatore slot),
| the Opportunity too, and the colleague gets the mention only.
*/

if (! function_exists('requestMentionUser')) {
    /**
     * @param  array<int, string>  $permissions
     */
    function requestMentionUser(array $permissions = []): User
    {
        foreach (['request-management.view', 'request-management.viewAll', 'notes.create'] as $permission) {
            Permission::findOrCreate($permission);
        }

        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }

    /**
     * An Offerta whose team is $author on GA1 only: the Operatore slot is free.
     *
     * @return array{0: User, 1: Opportunity, 2: Quote}
     */
    function requestMentionSetup(): array
    {
        $author = requestMentionUser(['request-management.view', 'notes.create']);
        $opportunity = Opportunity::factory()->create();
        $opportunity->managers()->attach($author->id, ['position' => ManagerPositions::GA1]);
        $quote = Quote::factory()->for($opportunity)->create(['operator_id' => null]);
        $quote->managers()->attach($author->id, ['position' => ManagerPositions::GA1]);

        return [$author, $opportunity, $quote];
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    function requestMentionPost(object $test, Opportunity $opportunity, User $mentioned, array $extra = []): TestResponse
    {
        return $test->postJson('/api/notes', [
            'entity_type' => 'request-management',
            'entity_id' => $opportunity->id,
            'body' => sprintf('Vedi <span data-type="mention" data-id="%d" data-label="%s">@%s</span>', $mentioned->id, $mentioned->name, $mentioned->name),
            'mentions' => [$mentioned->id],
            ...$extra,
        ]);
    }

    /**
     * @return array<int, int> userId => position
     */
    function requestMentionTeam(string $table, string $key, int $id): array
    {
        return DB::table($table)->where($key, $id)->pluck('position', 'user_id')->map(intval(...))->all();
    }
}

it('AC-001: a reader of the request notes may mention outside, as Gestore Account', function () {
    [$author, $opportunity] = requestMentionSetup();
    Sanctum::actingAs($author);

    $this->getJson("/api/notes?entity_type=request-management&entity_id={$opportunity->id}")
        ->assertOk()
        ->assertJsonPath('meta.mention_outside', ['allowed' => true, 'role' => 'account_manager']);

    $outsider = requestMentionUser(['request-management.view']);
    $item = collect($this->getJson("/api/notes/mentionable-users?entity_type=request-management&entity_id={$opportunity->id}&scope=extended&limit=100")
        ->assertOk()->json('items'))->firstWhere('id', $outsider->id);

    expect($item['in_record'])->toBeFalse()->and($item['has_module_access'])->toBeTrue();
});

it('AC-002/AC-003: an outsider mentioned on an offer joins its team and the opportunity, never as Operatore', function () {
    Notification::fake();
    [$author, $opportunity, $quote] = requestMentionSetup();
    $outsider = requestMentionUser(['request-management.view']);
    Sanctum::actingAs($author);

    requestMentionPost($this, $opportunity, $outsider, ['quote_id' => $quote->id])
        ->assertCreated()
        ->assertJsonPath('meta.enlisted_user_ids', [$outsider->id]);

    $quoteTeam = requestMentionTeam('quote_user', 'quote_id', $quote->id);
    $opportunityTeam = requestMentionTeam('opportunity_user', 'opportunity_id', $opportunity->id);

    expect($quoteTeam[$outsider->id])->toBe(3)
        ->and($opportunityTeam[$outsider->id])->toBe(3)
        ->and($quote->fresh()->operator_id)->toBeNull();

    Notification::assertSentToTimes($outsider, NoteMentionNotification::class, 1);
    Notification::assertSentTo($outsider, NoteMentionNotification::class, fn ($n) => str_contains($n->toArray($outsider)['message'], 'added you as Account Manager'));
    Notification::assertCount(1);

    $history = Activity::query()->where('subject_type', $opportunity->getMorphClass())->where('subject_id', $opportunity->id)
        ->where('description', 'Request management work update')->sole();
    expect($history->causer_id)->toBe($author->id)
        ->and($history->properties->get('attributes'))->toHaveKey('manager_slots');
});

it('AC-002: the enlisted colleague can then open the request', function () {
    [$author, $opportunity, $quote] = requestMentionSetup();
    $outsider = requestMentionUser(['request-management.view']);
    Sanctum::actingAs($author);

    requestMentionPost($this, $opportunity, $outsider, ['quote_id' => $quote->id])->assertCreated();

    Sanctum::actingAs($outsider);
    $this->getJson("/api/notes?entity_type=request-management&entity_id={$opportunity->id}")->assertOk();
});

it('AC-004: a general note cannot bring anyone in', function () {
    [$author, $opportunity, $quote] = requestMentionSetup();
    $outsider = requestMentionUser(['request-management.view']);
    Sanctum::actingAs($author);

    requestMentionPost($this, $opportunity, $outsider)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['mentions' => 'address the note to an offer']);

    expect(Note::count())->toBe(0)
        ->and(requestMentionTeam('quote_user', 'quote_id', $quote->id))->not->toHaveKey($outsider->id);
});

it('AC-005: a full team refuses the note and enlists nobody', function () {
    [$author, $opportunity, $quote] = requestMentionSetup();

    foreach (range(1, ManagerPositions::MAX) as $position) {
        if ($position !== ManagerPositions::GA1 && $position !== ManagerPositions::OPERATOR) {
            $quote->managers()->attach(User::factory()->create()->id, ['position' => $position]);
        }
    }

    $outsider = requestMentionUser(['request-management.view']);
    Sanctum::actingAs($author);

    requestMentionPost($this, $opportunity, $outsider, ['quote_id' => $quote->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['mentions' => $outsider->name]);

    expect(Note::count())->toBe(0)
        ->and(requestMentionTeam('quote_user', 'quote_id', $quote->id))->not->toHaveKey($outsider->id)
        ->and(requestMentionTeam('opportunity_user', 'opportunity_id', $opportunity->id))->not->toHaveKey($outsider->id);
});

it('AC-006: a reply enlists into the offer of its root note', function () {
    [$author, $opportunity, $quote] = requestMentionSetup();
    $root = Note::factory()->create([
        'notable_type' => $opportunity->getMorphClass(),
        'notable_id' => $opportunity->id,
        'quote_id' => $quote->id,
        'user_id' => $author->id,
    ]);
    $outsider = requestMentionUser(['request-management.view']);
    Sanctum::actingAs($author);

    requestMentionPost($this, $opportunity, $outsider, ['parent_id' => $root->id])
        ->assertCreated()
        ->assertJsonPath('meta.enlisted_user_ids', [$outsider->id]);

    expect(requestMentionTeam('quote_user', 'quote_id', $quote->id))->toHaveKey($outsider->id);
});
