<?php

use App\Models\User;
use Database\Seeders\AbsencesHrOnlyAlignmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

// One-shot (user decision 2026-12-16): the Assenze page only for HR and the
// administrators; every other role and direct grant loses the module.

uses(RefreshDatabase::class);

const ABSENCES_HR_ONLY_PERMISSIONS = [
    'absence-requests.viewAny', 'absence-requests.create', 'absence-requests.calendarOwn', 'absence-requests.calendarAll',
    'absence-types.viewAny', 'company-closures.viewAny',
];

function absencesHrOnlyRole(string $name, string ...$extra): Role
{
    $role = Role::findOrCreate($name, 'web');
    foreach ([...ABSENCES_HR_ONLY_PERMISSIONS, ...$extra] as $permission) {
        $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }

    return $role;
}

it('takes the Assenze module from every operator role, leaving their other permissions', function () {
    $operator = absencesHrOnlyRole('reparto-commerciale', 'tasks.viewAny');
    $user = User::factory()->create()->assignRole($operator);

    $this->seed(AbsencesHrOnlyAlignmentSeeder::class);

    expect($operator->fresh()->permissions->pluck('name')->all())->toBe(['tasks.viewAny'])
        ->and($user->fresh()->can('absence-requests.viewAny'))->toBeFalse()
        ->and($user->fresh()->can('tasks.viewAny'))->toBeTrue();
});

it('keeps the module for HR and the administrators', function () {
    foreach (AbsencesHrOnlyAlignmentSeeder::KEPT_ROLES as $name) {
        absencesHrOnlyRole($name);
    }

    $this->seed(AbsencesHrOnlyAlignmentSeeder::class);

    foreach (AbsencesHrOnlyAlignmentSeeder::KEPT_ROLES as $name) {
        expect(Role::findByName($name, 'web')->permissions->pluck('name')->sort()->values()->all())
            ->toBe(collect(ABSENCES_HR_ONLY_PERMISSIONS)->sort()->values()->all());
    }
});

it('drops a direct grant of the module and keeps an unrelated one', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('absence-requests.viewAny', 'web'), Permission::findOrCreate('tasks.viewAny', 'web'));

    $this->seed(AbsencesHrOnlyAlignmentSeeder::class);

    expect($user->fresh()->getDirectPermissions()->pluck('name')->all())->toBe(['tasks.viewAny']);
});
