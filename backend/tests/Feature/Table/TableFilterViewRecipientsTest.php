<?php

use App\Models\TableFilterView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

// Spec 0455 — saved table filters shared with specific people.

uses(RefreshDatabase::class);

const RECIPIENTS_VIEWS_URL = '/api/tables/users/filter-views';

beforeEach(function () {
    Permission::findOrCreate('table-filter-views.publish');
    $this->owner = userWithUserAbilities(['viewAny'])->givePermissionTo('table-filter-views.publish');
    $this->recipient = userWithUserAbilities(['viewAny']);
    $this->outsider = userWithUserAbilities(['viewAny']);
});

if (! function_exists('recipientsViewPayload')) {
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    function recipientsViewPayload(array $overrides = []): array
    {
        return array_merge(['name' => 'Per Mario', 'visibility' => 'users', 'filters' => []], $overrides);
    }
}

it('shows a users view to the owner and its recipients only (AC-001)', function () {
    Sanctum::actingAs($this->owner);
    $this->postJson(RECIPIENTS_VIEWS_URL, recipientsViewPayload(['recipient_ids' => [$this->recipient->id]]))
        ->assertCreated()
        ->assertJsonPath('data.visibility', 'users')
        ->assertJsonPath('data.recipients', [['id' => $this->recipient->id, 'name' => $this->recipient->name]]);

    Sanctum::actingAs($this->recipient);
    $this->getJson(RECIPIENTS_VIEWS_URL)->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.owned', false)
        ->assertJsonPath('data.0.owner_name', $this->owner->name)
        ->assertJsonPath('data.0.recipients', []);

    Sanctum::actingAs($this->outsider);
    $this->getJson(RECIPIENTS_VIEWS_URL)->assertOk()->assertJsonCount(0, 'data');
});

it('lets a recipient favorite a users view and 404s an outsider (AC-002)', function () {
    $view = TableFilterView::factory()->create(['user_id' => $this->owner->id, 'domain' => 'users', 'visibility' => 'users']);
    $view->recipients()->attach($this->recipient->id);

    Sanctum::actingAs($this->recipient);
    $this->postJson(RECIPIENTS_VIEWS_URL."/{$view->id}/favorite")->assertOk()->assertJsonPath('data.is_favorite', true);

    Sanctum::actingAs($this->outsider);
    $this->postJson(RECIPIENTS_VIEWS_URL."/{$view->id}/favorite")->assertNotFound();
});

it('replaces the recipients on update and empties them leaving users (AC-003)', function () {
    $view = TableFilterView::factory()->create(['user_id' => $this->owner->id, 'domain' => 'users', 'visibility' => 'users']);
    $view->recipients()->attach($this->recipient->id);
    Sanctum::actingAs($this->owner);

    $this->putJson(RECIPIENTS_VIEWS_URL."/{$view->id}", recipientsViewPayload(['recipient_ids' => [$this->outsider->id]]))
        ->assertOk()
        ->assertJsonPath('data.recipients.0.id', $this->outsider->id);
    expect($view->recipients()->pluck('users.id')->all())->toBe([$this->outsider->id]);

    $this->putJson(RECIPIENTS_VIEWS_URL."/{$view->id}", recipientsViewPayload(['visibility' => 'shared', 'recipient_ids' => [$this->outsider->id]]))
        ->assertOk()
        ->assertJsonPath('data.recipients', []);
    expect($view->recipients()->count())->toBe(0);
});

it('needs the publish permission to share with people (AC-004)', function () {
    Sanctum::actingAs($this->recipient);

    $this->postJson(RECIPIENTS_VIEWS_URL, recipientsViewPayload(['recipient_ids' => [$this->outsider->id]]))->assertForbidden();
});

it('rejects missing, empty, unknown, duplicated or owner recipients (AC-004)', function (callable $recipients) {
    Sanctum::actingAs($this->owner);

    $payload = recipientsViewPayload();
    $ids = $recipients($this->owner, $this->recipient);
    if ($ids !== 'absent') {
        $payload['recipient_ids'] = $ids;
    }

    $this->postJson(RECIPIENTS_VIEWS_URL, $payload)->assertUnprocessable();
    expect(TableFilterView::query()->count())->toBe(0);
})->with([
    'absent' => [fn () => 'absent'],
    'empty' => [fn () => []],
    'unknown' => [fn () => [999_999]],
    'duplicated' => [fn (User $owner, User $recipient) => [$recipient->id, $recipient->id]],
    'owner' => [fn (User $owner) => [$owner->id]],
]);
