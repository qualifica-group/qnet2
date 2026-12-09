<?php

use App\Models\EmploymentProfile;
use App\Models\Quote;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use Database\Seeders\QualificaDuplicateUserMergeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function mergeSeederAccounts(): array
{
    $keep = User::factory()->create(['email' => QualificaDuplicateUserMergeSeeder::KEEP_EMAIL, 'name' => 'Yadin De Pina Calderon']);
    $keep->personalData()->create(['type' => 'individual', 'first_name' => 'Yadin', 'last_name' => 'De Pina Calderon']);
    $drop = User::factory()->create(['email' => QualificaDuplicateUserMergeSeeder::DROP_EMAIL, 'name' => 'Lilly Claderon']);
    $drop->personalData()->create(['type' => 'individual', 'first_name' => 'Lilly', 'last_name' => 'Claderon']);

    return [$keep, $drop];
}

it('moves everything of the dropped account onto the kept one, deletes it and renames the kept one', function () {
    [$keep, $drop] = mergeSeederAccounts();
    $other = User::factory()->create();
    $keptProfile = EmploymentProfile::factory()->create(['user_id' => $keep->id]);
    EmploymentProfile::factory()->create(['user_id' => $drop->id]);
    $quote = Quote::factory()->create(['operator_id' => $drop->id]);
    $sharedTask = Task::factory()->forCreator($drop)->create();
    $sharedTask->assignees()->attach([$keep->id, $drop->id]);
    $ownTask = Task::factory()->forCreator($other)->create();
    $ownTask->assignees()->attach($drop->id);
    $entry = TimeEntry::factory()->forUser($drop)->create();
    activity()->causedBy($drop)->log('worked');

    $this->seed(QualificaDuplicateUserMergeSeeder::class);

    expect(User::query()->whereKey($drop->id)->exists())->toBeFalse()
        ->and($quote->fresh()->operator_id)->toBe($keep->id)
        ->and($sharedTask->fresh()->creator_id)->toBe($keep->id)
        // Both on the same task: one assignment left, the kept account's.
        ->and($sharedTask->assignees()->pluck('users.id')->all())->toBe([$keep->id])
        ->and($ownTask->assignees()->pluck('users.id')->all())->toBe([$keep->id])
        ->and($entry->fresh()->user_id)->toBe($keep->id)
        ->and(DB::table('activity_log')->where('description', 'worked')->value('causer_id'))->toBe($keep->id)
        // One employment profile per user: the kept account's stays.
        ->and(EmploymentProfile::query()->where('user_id', $keep->id)->pluck('id')->all())->toBe([$keptProfile->id])
        ->and(DB::table('personal_data')->where('personable_id', $drop->id)->exists())->toBeFalse()
        ->and($keep->fresh()->name)->toBe('Lilli Claderon')
        ->and($keep->fresh()->email)->toBe(QualificaDuplicateUserMergeSeeder::KEEP_EMAIL)
        ->and($keep->fresh()->personalData->only(['first_name', 'last_name']))->toBe(['first_name' => 'Lilli', 'last_name' => 'Claderon'])
        ->and($other->fresh())->not->toBeNull();
});

it('only renames on a second run, and does nothing without the kept account', function () {
    [$keep] = mergeSeederAccounts();

    $this->seed(QualificaDuplicateUserMergeSeeder::class);
    $this->seed(QualificaDuplicateUserMergeSeeder::class);

    expect($keep->fresh()->name)->toBe('Lilli Claderon')
        ->and(User::query()->count())->toBe(1);

    $keep->delete();
    $this->seed(QualificaDuplicateUserMergeSeeder::class);

    expect(User::query()->count())->toBe(0);
});
