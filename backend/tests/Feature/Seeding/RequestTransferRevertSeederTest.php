<?php

declare(strict_types=1);

use App\Models\Contract;
use App\Models\DocumentLayout;
use App\Models\Opportunity;
use App\Models\ProformaRequest;
use App\Models\Quote;
use App\Models\QuoteWorkflowStatus;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RequestTransferRevertSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

// One-shot 2026-12-16: two offers go back to how they were before one
// operator moved them to the Regione and worked on them.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach ([145, 20, 21, 22, 435] as $userId) {
        User::factory()->create(['id' => $userId]);
    }

    foreach ([354, 366, 536] as $statusId) {
        QuoteWorkflowStatus::factory()->create(['id' => $statusId]);
    }

    foreach ([1, 16] as $layoutId) {
        DocumentLayout::factory()->create(['id' => $layoutId]);
    }
});

/**
 * The offer as she left it: on the opportunity the transfer created, edited,
 * with the contract, commessa and tasks its "Da convocare" opened.
 *
 * @return array{quote: Quote, workOrder: WorkOrder, tasks: array<int, Task>}
 */
function transferRevertOffer(int $quoteId, int $originId, int $transferredId, int $operatorId): array
{
    $origin = Opportunity::factory()->create(['id' => $originId]);
    $origin->managers()->attach([$operatorId => ['position' => 2], 145 => ['position' => 4]]);
    $transferred = Opportunity::factory()->create(['id' => $transferredId]);
    $transferred->managers()->attach([435 => ['position' => 1], $operatorId => ['position' => 2], 145 => ['position' => 4]]);

    $quote = Quote::factory()->for($transferred)->create(['id' => $quoteId, 'quote_workflow_status_id' => 366]);
    $quote->forceFill(['layout_id' => 16, 'title' => 'Manual title', 'title_is_manual' => true])->saveQuietly();
    $quote->managers()->attach([435 => ['position' => 1], $operatorId => ['position' => 2], 145 => ['position' => 4]]);

    Contract::factory()->create(['quote_id' => $quote->id]);
    $workOrder = WorkOrder::factory()->create(['quote_id' => $quote->id]);
    $parent = Task::factory()->create(['work_order_id' => $workOrder->id, 'opportunity_id' => $transferred->id]);
    $child = Task::factory()->create(['work_order_id' => $workOrder->id, 'opportunity_id' => $transferred->id, 'parent_task_id' => $parent->id]);

    return ['quote' => $quote, 'workOrder' => $workOrder, 'tasks' => [$parent, $child]];
}

it('puts the offer back on the person opportunity with its fields and team, and removes what the edits opened', function () {
    $offer = transferRevertOffer(33133, 35149, 35158, 22);

    $this->seed(RequestTransferRevertSeeder::class);

    $quote = Quote::query()->with('managers')->findOrFail(33133);
    expect($quote->opportunity_id)->toBe(35149)
        ->and($quote->quote_workflow_status_id)->toBe(536)
        ->and($quote->layout_id)->toBe(1)
        ->and($quote->title_is_manual)->toBeFalse()
        ->and($quote->managers->mapWithKeys(fn (User $user) => [$user->id => $user->pivot->position])->all())->toBe([22 => 2])
        ->and(Opportunity::query()->findOrFail(35149)->managers()->pluck('users.id')->all())->toBe([22])
        ->and(Opportunity::query()->find(35158))->toBeNull()
        ->and(Contract::query()->where('quote_id', 33133)->exists())->toBeFalse()
        ->and(WorkOrder::query()->find($offer['workOrder']->id))->toBeNull()
        ->and(Task::query()->whereKey(array_map(fn (Task $task) => $task->id, $offer['tasks']))->exists())->toBeFalse()
        ->and(Activity::query()->where('event', 'transfer.reverted')->where('subject_id', 33133)->exists())->toBeTrue();

    $this->seed(RequestTransferRevertSeeder::class);

    expect(Activity::query()->where('event', 'transfer.reverted')->count())->toBe(1);
});

it('leaves 33116 alone: its commessa stays and only its Anagrafica Utente is filled elsewhere', function () {
    transferRevertOffer(33116, 35131, 35157, 20);

    $this->seed(RequestTransferRevertSeeder::class);

    expect(Quote::query()->findOrFail(33116)->opportunity_id)->toBe(35157)
        ->and(Contract::query()->where('quote_id', 33116)->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'transfer.reverted')->exists())->toBeFalse();
});

it('skips an offer whose commessa has accounting documents or was worked on by someone else', function () {
    $invoiced = transferRevertOffer(33133, 35149, 35158, 22);
    ProformaRequest::factory()->create(['work_order_id' => $invoiced['workOrder']->id]);
    $worked = transferRevertOffer(33134, 35152, 35160, 21);
    activity('tasks')->performedOn($worked['tasks'][0])->causedBy(User::query()->findOrFail(20))->event('updated')->log('Worked on');

    $this->seed(RequestTransferRevertSeeder::class);

    expect(Quote::query()->findOrFail(33133)->opportunity_id)->toBe(35158)
        ->and(Contract::query()->where('quote_id', 33133)->exists())->toBeTrue()
        ->and(Quote::query()->findOrFail(33134)->opportunity_id)->toBe(35160)
        ->and(WorkOrder::query()->find($worked['workOrder']->id))->not->toBeNull();
});
