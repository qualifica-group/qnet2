<?php

use App\Enums\FilterViewVisibility;
use App\Models\TableFilterView;
use App\Models\User;
use App\Models\UserTableFilter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Coverage for the data migration that moves the Commesse page's saved
 * "Utenti" filter (`team_members`) to "Responsabili" (`supervisors`), user
 * request 2026-12-01.
 */
uses(RefreshDatabase::class);

function teamMembersFilterMigration(): Migration
{
    return require database_path('migrations/2027_01_01_100000_rename_work_orders_team_members_advanced_filter.php');
}

it('moves the picked users of a saved filter view to the supervisors filter, keeping every other filter', function () {
    $view = TableFilterView::create([
        'user_id' => User::factory()->create()->id,
        'domain' => 'work-orders',
        'name' => 'a mio nome',
        'filters' => [],
        'visibility' => FilterViewVisibility::Private,
        'advanced_filters' => ['team_members' => [30], 'month' => 4],
    ]);

    teamMembersFilterMigration()->up();

    expect($view->fresh()->advanced_filters)->toBe(['month' => 4, 'supervisors' => [30]]);
});

it('moves the applied filter state too, and down() brings it back', function () {
    $state = UserTableFilter::create([
        'user_id' => User::factory()->create()->id,
        'domain' => 'work-orders',
        'filters' => [],
        'advanced_filters' => ['team_members' => [5]],
    ]);

    teamMembersFilterMigration()->up();
    expect($state->fresh()->advanced_filters)->toBe(['supervisors' => [5]]);

    teamMembersFilterMigration()->down();
    expect($state->fresh()->advanced_filters)->toBe(['team_members' => [5]]);
});

it('leaves another domain untouched', function () {
    $state = UserTableFilter::create([
        'user_id' => User::factory()->create()->id,
        'domain' => 'project-work-orders',
        'filters' => [],
        'advanced_filters' => ['team_members' => [5]],
    ]);

    teamMembersFilterMigration()->up();

    expect($state->fresh()->advanced_filters)->toBe(['team_members' => [5]]);
});
