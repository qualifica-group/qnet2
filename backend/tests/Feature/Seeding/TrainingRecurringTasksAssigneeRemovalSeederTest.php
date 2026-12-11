<?php

use App\Enums\TaskStatusGroup;
use App\Models\Task;
use App\Models\TaskRecurrence;
use App\Models\TaskStatus;
use App\Models\User;
use Database\Seeders\TrainingRecurringTasksAssigneeRemovalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->samantha = User::factory()->create(['email' => TrainingRecurringTasksAssigneeRemovalSeeder::USER_EMAIL]);
    $this->colleague = User::factory()->create();
    $this->trainingSeries = TaskRecurrence::factory()->create(['id' => TrainingRecurringTasksAssigneeRemovalSeeder::RECURRENCE_IDS[0]]);
    $this->openStatus = TaskStatus::factory()->group(TaskStatusGroup::Open)->create();

    $this->occurrence = function (array $assignees, ?TaskStatus $status = null, ?TaskRecurrence $series = null): Task {
        $task = Task::factory()->inStatus($status ?? $this->openStatus)->create([
            'task_recurrence_id' => ($series ?? $this->trainingSeries)->id,
        ]);
        $task->assignees()->sync(collect($assignees)->pluck('id')->all());

        return $task;
    };
});

it('removes her from the open occurrences of the training series and keeps the other assignees', function () {
    $open = ($this->occurrence)([$this->samantha, $this->colleague]);
    $inValidation = ($this->occurrence)(
        [$this->samantha, $this->colleague],
        TaskStatus::factory()->group(TaskStatusGroup::InValidation)->create(),
    );

    $this->seed(TrainingRecurringTasksAssigneeRemovalSeeder::class);

    expect($open->assignees()->pluck('users.id')->all())->toBe([$this->colleague->id])
        ->and($inValidation->assignees()->pluck('users.id')->all())->toBe([$this->colleague->id]);
});

it('keeps closed occurrences, other series and occurrences where she is the only assignee', function () {
    $closed = ($this->occurrence)(
        [$this->samantha, $this->colleague],
        TaskStatus::factory()->group(TaskStatusGroup::ClosedPositive)->create(),
    );
    $otherSeries = ($this->occurrence)([$this->samantha, $this->colleague], series: TaskRecurrence::factory()->create());
    $soleAssignee = ($this->occurrence)([$this->samantha]);

    $this->seed(TrainingRecurringTasksAssigneeRemovalSeeder::class);

    foreach ([$closed, $otherSeries, $soleAssignee] as $task) {
        expect($task->assignees()->whereKey($this->samantha->id)->exists())->toBeTrue();
    }
});

it('changes nothing on a re-run', function () {
    ($this->occurrence)([$this->samantha, $this->colleague]);

    $this->seed(TrainingRecurringTasksAssigneeRemovalSeeder::class);
    $this->seed(TrainingRecurringTasksAssigneeRemovalSeeder::class);

    expect((new TrainingRecurringTasksAssigneeRemovalSeeder)->openTasksAssignedTo($this->samantha))->toBeEmpty();
});
