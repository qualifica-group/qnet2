<?php

declare(strict_types=1);

namespace App\Services\TimeEntries;

use App\DataObjects\TimeEntries\ResolvedTimeEntryLinks;
use App\DataObjects\TimeEntries\TimeEntryData;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for the `time-entries` resource (spec 0122, MT-B2).
 *
 * Thin on purpose: the only write-time rule that a FormRequest structurally
 * cannot enforce is D-5 (the link/title override), delegated whole to
 * TimeEntryLinkResolver — see its own docblock for why. Everything else
 * (ownership, permissions) is decided by the controller before either
 * method here ever runs. Every write also mirrors `notes` as a comment on
 * the linked commessa (WorkOrderNoteSynchronizer), in the same transaction
 * as the TimeEntry row.
 *
 * Spec 0462: a voce created without a Task creates its own (TimeEntryOwnTask),
 * keeps it equal on update and deletes it with itself, all inside the same
 * transaction as the voce.
 *
 * @see TimeEntryLinkResolver
 * @see WorkOrderNoteSynchronizer
 * @see TimeEntryOwnTask
 */
final class TimeEntryService
{
    /**
     * Relations eager-loaded for TimeEntryResource, so a single request
     * never N+1s (preventLazyLoading, backend.md §3). PUBLIC (MT-B3): the
     * list/stats read path (`TimeEntryDaySetBuilder`) eager-loads its own
     * `TimeEntry` query with this SAME set, so `TimeEntryResource`/the
     * pulse task-type clustering never risk drifting from what this class
     * loads for store/show/update.
     *
     * @var array<int, string>
     */
    public const array DETAIL_RELATIONS = ['user', 'taskType', 'taskCategory', 'registry', 'opportunity', 'workOrder', 'task', 'workOrderStage'];

    public function __construct(
        private readonly TimeEntryLinkResolver $linkResolver,
        private readonly WorkOrderNoteSynchronizer $workOrderNoteSynchronizer,
        private readonly TimeEntryOwnTask $ownTask,
    ) {}

    /**
     * Create a TimeEntry for $owner (data_contract POST). $owner is
     * resolved by the controller — the authenticated actor by default, or
     * an explicit `user_id` gated by `time-entries.manageAll` (AC-007).
     * $actor is who registers it, the creator of its own Task (spec 0462,
     * D-1); it defaults to $owner.
     */
    public function create(TimeEntryData $data, User $owner, ?User $actor = null): TimeEntry
    {
        $actor ??= $owner;

        // Step 1: D-5 — resolve title/registry/opportunity/work_order/task,
        // BEFORE the row exists, so a refusal creates nothing.
        $links = $this->linkResolver->resolve($data, $owner);

        // Step 2: build, with the owner taken from the caller rather than
        // the payload.
        $entry = new TimeEntry($data->attributes());
        $entry->user_id = $owner->id;
        $this->applyLinks($entry, $links);

        // Step 3: without a Task the voce creates its own (spec 0462, D-1),
        // then mirrors the note as a commessa comment and persists.
        DB::transaction(function () use ($entry, $actor): void {
            if ($entry->task_id === null) {
                $this->ownTask->create($entry, $actor);
            }

            $this->persist($entry);
        });

        return $this->loadDetail($entry);
    }

    /**
     * Update a TimeEntry (data_contract PUT — a full replace, not a partial
     * PATCH, see UpdateTimeEntryRequest). The owner never changes on update
     * (`user_id` is `prohibited`), so D-5's Task-visibility check keeps
     * running against the entry's OWN (immutable) user, never the acting
     * admin on a manageAll edit of someone else's row.
     */
    public function update(TimeEntry $entry, TimeEntryData $data): TimeEntry
    {
        $owner = User::query()->findOrFail($entry->user_id);
        $ownsTask = $entry->ownsTask();

        if ($ownsTask) {
            $data = $this->ownTaskPayload($entry, $data);
        }

        // Step 1: D-5 again, against the RESULTING payload. $entry's OWN
        // (pre-write) stage feeds spec 0163 D-2's "unless it changes" waiver
        // on the closed-stage check.
        $links = $this->linkResolver->resolve($data, $owner, $entry->work_order_stage_id);

        // Step 2: apply.
        $entry->fill($data->attributes());
        $this->applyLinks($entry, $links);

        // Step 3: re-sync the commessa comment (changed text, changed or
        // cleared commessa), persist, and carry the voce onto its own Task
        // (spec 0462, D-3), keeping the link the free resolution cleared.
        DB::transaction(function () use ($entry, $ownsTask): void {
            if (! $ownsTask) {
                $this->persist($entry);

                return;
            }

            $entry->task_id = $entry->getOriginal('task_id');
            $this->persist($entry);
            $this->ownTask->sync($entry);
        });

        return $this->loadDetail($entry);
    }

    public function delete(TimeEntry $entry): void
    {
        DB::transaction(function () use ($entry): void {
            $this->workOrderNoteSynchronizer->detach($entry);
            $entry->delete();

            // Spec 0462, D-4: its own Task goes with it.
            if ($entry->ownsTask()) {
                $this->ownTask->deleteAfter($entry);
            }
        });
    }

    public function loadDetail(TimeEntry $entry): TimeEntry
    {
        return $entry->load(self::DETAIL_RELATIONS);
    }

    private function persist(TimeEntry $entry): void
    {
        DB::transaction(function () use ($entry): void {
            $this->workOrderNoteSynchronizer->sync($entry);
            $entry->save();
        });
    }

    /**
     * Spec 0462, D-3: a voce that owns its Task is resolved as a free voce;
     * linking it to ANOTHER Task is refused.
     *
     * @throws ValidationException
     */
    private function ownTaskPayload(TimeEntry $entry, TimeEntryData $data): TimeEntryData
    {
        if ($data->taskId !== null && $data->taskId !== $entry->task_id) {
            throw ValidationException::withMessages([
                'task_id' => [__('This time entry is its own task and cannot be linked to another one.')],
            ]);
        }

        return $data->withoutTask((string) $entry->title);
    }

    private function applyLinks(TimeEntry $entry, ResolvedTimeEntryLinks $links): void
    {
        $entry->title = $links->title;
        $entry->registry_id = $links->registryId;
        $entry->opportunity_id = $links->opportunityId;
        $entry->work_order_id = $links->workOrderId;
        $entry->task_id = $links->taskId;
        $entry->work_order_stage_id = $links->workOrderStageId;
        $entry->task_category_id = $links->taskCategoryId;
    }
}
