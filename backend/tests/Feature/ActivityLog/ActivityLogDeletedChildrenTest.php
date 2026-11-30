<?php

use App\Models\Address;
use App\Models\Attachment;
use App\Models\Contact;
use App\Models\PersonalData;
use App\Models\User;
use App\Models\WorkOrder;
use App\RichText\RichText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/**
 * A contact, address or document deleted by mistake stays in the history of
 * the record it belonged to, with every value it had, so it can be entered
 * again. Once the row is gone the timeline can no longer reach it through the
 * relation: the owner recorded on the `deleted` entry (RecordsActivityOwner)
 * is what links it back.
 */
if (! function_exists('deletedChildrenUsersActor')) {
    function deletedChildrenUsersActor(): User
    {
        foreach (['view', 'viewActivity'] as $ability) {
            Permission::findOrCreate("users.{$ability}");
        }

        $actor = User::factory()->create();
        $actor->givePermissionTo(['users.view', 'users.viewActivity']);

        return $actor;
    }
}

if (! function_exists('deletedChildrenProfile')) {
    /**
     * @return array{user: User, personalData: PersonalData}
     */
    function deletedChildrenProfile(): array
    {
        $user = User::factory()->create();
        $personalData = PersonalData::factory()->individual()->for($user, 'personable')->create();

        return compact('user', 'personalData');
    }
}

if (! function_exists('deletedChildrenItems')) {
    /**
     * @return Collection<int, array<string, mixed>>
     */
    function deletedChildrenItems(string $resource, int $id): Collection
    {
        return collect(test()->getJson("/api/activity-log/{$resource}/{$id}")->assertOk()->json('data.items'));
    }
}

it('keeps the whole history of a deleted contact, its value included', function () {
    Sanctum::actingAs(deletedChildrenUsersActor());
    $profile = deletedChildrenProfile();
    $contact = Contact::factory()->email()->for($profile['personalData'], 'contactable')
        ->create(['value' => 'mario.rossi@example.com']);
    $contact->delete();

    $entries = deletedChildrenItems('users', $profile['user']->id)
        ->where('module', $contact->getMorphClass())
        ->where('subject_id', $contact->id);
    $deleted = $entries->firstWhere('event', 'deleted');

    expect($entries->pluck('event')->all())->toContain('created', 'deleted')
        ->and(collect($deleted['changes'])->firstWhere('field', 'value')['old_value'])->toBe('mario.rossi@example.com');
});

it('keeps a deleted address with its street lines', function () {
    Sanctum::actingAs(deletedChildrenUsersActor());
    $profile = deletedChildrenProfile();
    $address = Address::factory()->for($profile['personalData'], 'addressable')->create(['line1' => 'Via Roma 1']);
    $address->delete();

    $deleted = deletedChildrenItems('users', $profile['user']->id)
        ->where('module', $address->getMorphClass())
        ->firstWhere('event', 'deleted');

    expect(collect($deleted['changes'])->firstWhere('field', 'line1')['old_value'])->toBe('Via Roma 1');
});

it('never shows a contact deleted from another record', function () {
    Sanctum::actingAs(deletedChildrenUsersActor());
    $profile = deletedChildrenProfile();
    $other = deletedChildrenProfile();
    $foreign = Contact::factory()->email()->for($other['personalData'], 'contactable')->create();
    $foreign->delete();

    expect(deletedChildrenItems('users', $profile['user']->id)->where('module', $foreign->getMorphClass()))
        ->toBeEmpty();
});

it('keeps a deleted document but not a deleted rich text image', function () {
    $workOrder = WorkOrder::factory()->create();
    $permissions = ['work-orders.view', 'work-orders.viewActivity', 'work-orders.viewDocuments', 'attachments.viewAny'];
    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission);
    }
    $actor = User::factory()->create();
    $actor->givePermissionTo($permissions);
    $workOrder->participants()->attach($actor->id, ['position' => 0]);
    Sanctum::actingAs($actor);

    $document = Attachment::factory()->for($workOrder, 'attachable')
        ->create(['collection' => Attachment::DOCUMENTS_COLLECTION, 'original_name' => 'contratto.pdf']);
    $image = Attachment::factory()->for($workOrder, 'attachable')
        ->create(['collection' => RichText::ATTACHMENT_COLLECTION]);
    $document->delete();
    $image->delete();

    $attachments = deletedChildrenItems('work-orders', $workOrder->id)->where('module', $document->getMorphClass());
    $deleted = $attachments->firstWhere('event', 'deleted');

    expect($attachments->pluck('subject_id')->unique()->values()->all())->toBe([$document->id])
        ->and(collect($deleted['changes'])->firstWhere('field', 'original_name')['old_value'])->toBe('contratto.pdf');
});
