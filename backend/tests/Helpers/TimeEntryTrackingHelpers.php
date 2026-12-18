<?php

use App\Models\TaskType;
use App\Models\User;
use Spatie\Permission\Models\Permission;

// Shared by the spec 0460 tests (note, category, cost, team activity).

if (! function_exists('trackingActorWith')) {
    /**
     * An actor with the given `time-entries` abilities; with `$hourlyRate` a contract condition
     * paying that rate per hour is in force from `$since`.
     *
     * @param  array<int, string>  $abilities
     */
    function trackingActorWith(array $abilities, ?string $hourlyRate = null, string $since = '2000-01-01'): User
    {
        foreach (['viewAny', 'view', 'create', 'update', 'delete', 'manageAll', 'viewAll', 'viewCost'] as $ability) {
            Permission::findOrCreate("time-entries.{$ability}");
        }

        $factory = User::factory();
        if ($hourlyRate !== null) {
            $factory = $factory->withEmployment(fn ($employment) => $employment->paidHourly($hourlyRate, $since));
        }

        $user = $factory->create();
        $user->givePermissionTo(array_map(fn (string $ability): string => "time-entries.{$ability}", $abilities));

        return $user;
    }
}

if (! function_exists('trackingPayload')) {
    /**
     * A valid POST/PUT /api/time-entries body, note included (spec 0460, D-5).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    function trackingPayload(array $overrides = []): array
    {
        return [
            'date' => '2026-09-14',
            'title' => 'Chiamata cliente',
            'task_type_id' => TaskType::factory()->create()->id,
            'minutes' => 90,
            'notes' => 'Chiamata di aggiornamento',
            ...$overrides,
        ];
    }
}
