<?php

use App\Http\Resources\ActivityLog\ActivityLogEntryResource;
use App\Models\Referent;
use App\Models\User;
use App\Services\ActivityLog\ForeignKeyLabelResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

/**
 * Spatie 4 stores a `deleted` entry's last state under `properties.old`
 * (never `attributes`): the history must expose it, so a record removed by
 * mistake can be read back in full. Built from a REAL delete, not a
 * hand-written payload, so the test follows the package's actual shape.
 */
function deletedActivityOf(Referent $referent): Activity
{
    $referent->delete();

    return Activity::query()
        ->with('causer')
        ->where('subject_type', $referent->getMorphClass())
        ->where('subject_id', $referent->id)
        ->where('event', 'deleted')
        ->sole();
}

it('exposes every field of a deleted record as its old value', function () {
    $referent = Referent::factory()->create([
        'name' => 'Mario Rossi',
        'notes' => 'Referente storico, preferisce essere contattato al mattino.',
    ]);

    $changes = collect((new ActivityLogEntryResource(deletedActivityOf($referent)))->toArray(new Request)['changes'])
        ->keyBy('field');

    expect($changes['name']['old_value'])->toBe('Mario Rossi')
        ->and($changes['name']['new_value'])->toBeNull()
        ->and($changes['notes']['old_value'])->toBe('Referente storico, preferisce essere contattato al mattino.');
});

it('resolves the foreign key labels of a deleted record', function () {
    $user = User::factory()->create(['name' => 'Utente Collegato']);
    $referent = Referent::factory()->create(['user_id' => $user->id]);
    $activity = deletedActivityOf($referent);

    $labels = app(ForeignKeyLabelResolver::class)->resolve(collect([$activity]));
    $changes = collect((new ActivityLogEntryResource($activity, $labels))->toArray(new Request)['changes'])
        ->keyBy('field');

    expect($changes['user_id']['old_display'])->toBe('Utente Collegato');
});
