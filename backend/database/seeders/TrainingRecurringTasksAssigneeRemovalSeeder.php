<?php

namespace Database\Seeders;

use App\Enums\TaskStatusGroup;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One-shot removing Samantha Egle Castagna, who no longer works in training,
 * from the assignees of the still open occurrences of the training recurring
 * series (user request 2026-12-11):
 * `php artisan db:seed --class=TrainingRecurringTasksAssigneeRemovalSeeder --force`.
 *
 * She was already removed by hand from each series' first task, the template
 * every new occurrence copies its assignees from, so no new occurrence
 * reaches her; this clears the ones generated before. Closed occurrences stay
 * as history. An occurrence where she is the only assignee is left untouched
 * and listed, since removing her would leave it to nobody. A re-run finds
 * nothing.
 */
class TrainingRecurringTasksAssigneeRemovalSeeder extends Seeder
{
    public const string USER_EMAIL = 'samantha.castagna@qualificagroup.com';

    /**
     * Production ids of the training series: Attività giornaliere (11, 26),
     * Monitoraggio corsi in presenza (52) and in FAD (53), Caricamento
     * corsi/presenze Formalab (161), Invio report KPI settimanale (165),
     * Call di allineamento giornaliera (166).
     *
     * @var array<int, int>
     */
    public const array RECURRENCE_IDS = [11, 26, 52, 53, 161, 165, 166];

    public function run(): void
    {
        // Step 1: the user to remove
        $user = User::query()->where('email', self::USER_EMAIL)->first();

        if ($user === null) {
            $this->command?->info('Utente '.self::USER_EMAIL.' non trovato: nulla da fare.');

            return;
        }

        // Step 2: her open occurrences of the training series, split on whether someone else keeps them
        [$sharedTasks, $soleTasks] = $this->openTasksAssignedTo($user)
            ->partition(static fn (Task $task): bool => $task->assignees_count > 1);

        // Step 3: detach her from every shared one, all or none
        DB::transaction(static fn () => $sharedTasks->each(
            static fn (Task $task) => $task->assignees()->detach($user->id),
        ));

        // Step 4: report
        $this->report($sharedTasks, $soleTasks);
    }

    /**
     * @return Collection<int, Task>
     */
    public function openTasksAssignedTo(User $user): Collection
    {
        $closingGroups = array_values(array_filter(
            TaskStatusGroup::cases(),
            static fn (TaskStatusGroup $group): bool => $group->isClosing(),
        ));

        return Task::query()
            ->whereIn('task_recurrence_id', self::RECURRENCE_IDS)
            ->whereHas('assignees', static fn (Builder $query) => $query->whereKey($user->id))
            ->whereHas('taskStatus', static fn (Builder $query) => $query->whereNotIn('group', $closingGroups))
            ->withCount('assignees')
            ->orderBy('end_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, Task>  $sharedTasks
     * @param  Collection<int, Task>  $soleTasks
     */
    private function report(Collection $sharedTasks, Collection $soleTasks): void
    {
        $rows = static fn (Collection $tasks): array => $tasks->map(static fn (Task $task): array => [
            $task->id,
            $task->task_recurrence_id,
            $task->title,
            $task->end_date?->toDateString(),
        ])->all();

        if ($sharedTasks->isNotEmpty()) {
            $this->command?->table(['Task', 'Serie', 'Titolo', 'Scadenza'], $rows($sharedTasks));
        }

        $this->command?->info(sprintf('Rimossa da %d task aperte.', $sharedTasks->count()));

        if ($soleTasks->isNotEmpty()) {
            $this->command?->warn('Non toccate, perche\' e\' l\'unica assegnataria:');
            $this->command?->table(['Task', 'Serie', 'Titolo', 'Scadenza'], $rows($soleTasks));
        }
    }
}
