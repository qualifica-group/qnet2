<?php

declare(strict_types=1);

namespace App\Services\WorkOrders;

use App\DataObjects\WorkOrders\UpdateWorkOrderLinePaymentData;
use App\Models\Product;
use App\Models\QuoteLine;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderLinePayment;
use App\Models\WorkOrderPaymentStatus;
use App\Notifications\WorkOrderLineDeliverableNotification;
use App\Support\Notifications\RecordDetails;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

/**
 * Saves the payment data of one commessa line (spec 0201, D-3/D-11) or of
 * several at once (spec 0333): the record is created on the first save, only
 * the submitted keys change. Every status change is written as one note on
 * the commessa (WorkOrderPaymentStatusNote, user request 2026-12-17). When the
 * status moves from a non-deliverable (or empty) one to one that allows
 * delivery, the commessa's supervisors and participants are notified
 * (D-4/D-13), never the actor, once per user: a bulk save sends ONE
 * notification listing every line that became deliverable.
 */
final class WorkOrderLinePaymentWriter
{
    public function __construct(private readonly WorkOrderPaymentStatusNote $statusNote) {}

    public function handle(WorkOrder $workOrder, QuoteLine $line, UpdateWorkOrderLinePaymentData $data, User $actor): WorkOrderLinePayment
    {
        return DB::transaction(function () use ($workOrder, $line, $data, $actor): WorkOrderLinePayment {
            // Step 1: apply only the submitted keys
            [$payment, $previousStatusId] = $this->apply($workOrder, $line, $data);
            $statusId = $payment->work_order_payment_status_id;

            // Step 2: the status change in the commessa's notes
            if ($previousStatusId !== $statusId) {
                $this->statusNote->record($workOrder, [$this->change($line, $previousStatusId, $statusId)], $actor);
            }

            // Step 3: tell the team when the line just became deliverable
            if ($this->becameDeliverable($previousStatusId, $statusId)) {
                $this->notifyDeliverable($workOrder, collect([$line]), $payment, $actor);
            }

            return $payment;
        });
    }

    /**
     * The same keys on every line, in one transaction (spec 0333, D-2/D-4).
     *
     * @param  Collection<int, QuoteLine>  $lines
     */
    public function handleMany(WorkOrder $workOrder, Collection $lines, UpdateWorkOrderLinePaymentData $data, User $actor): void
    {
        DB::transaction(function () use ($workOrder, $lines, $data, $actor): void {
            // Step 1: apply the keys line by line, keeping the status changes and the lines that just became deliverable
            $changes = [];
            $deliverable = collect();
            $payment = null;

            foreach ($lines as $line) {
                [$saved, $previousStatusId] = $this->apply($workOrder, $line, $data);
                $statusId = $saved->work_order_payment_status_id;

                if ($previousStatusId !== $statusId) {
                    $changes[] = $this->change($line, $previousStatusId, $statusId);
                }

                if ($this->becameDeliverable($previousStatusId, $statusId)) {
                    $deliverable->push($line);
                    $payment = $saved;
                }
            }

            // Step 2: one note for every status change
            $this->statusNote->record($workOrder, $changes, $actor);

            // Step 3: one notification for all the deliverable lines
            if ($payment !== null) {
                $this->notifyDeliverable($workOrder, $deliverable, $payment, $actor);
            }
        });
    }

    /**
     * @return array{0: WorkOrderLinePayment, 1: ?int} the saved record and its status before the save
     */
    private function apply(WorkOrder $workOrder, QuoteLine $line, UpdateWorkOrderLinePaymentData $data): array
    {
        $payment = WorkOrderLinePayment::query()->firstOrNew([
            'work_order_id' => $workOrder->id,
            'quote_line_id' => $line->id,
        ]);
        $previousStatusId = $payment->work_order_payment_status_id;

        $payment->fill($data->attributes())->save();

        return [$payment, $previousStatusId];
    }

    /**
     * @return array{product_id: ?int, from: ?int, to: ?int}
     */
    private function change(QuoteLine $line, ?int $from, ?int $to): array
    {
        return ['product_id' => $line->product_id, 'from' => $from, 'to' => $to];
    }

    private function becameDeliverable(?int $previousStatusId, ?int $statusId): bool
    {
        return ! $this->isDeliverable($previousStatusId) && $this->isDeliverable($statusId);
    }

    private function isDeliverable(?int $statusId): bool
    {
        return $statusId !== null
            && WorkOrderPaymentStatus::query()->whereKey($statusId)->where('allows_delivery', true)->exists();
    }

    /**
     * @param  SupportCollection<int, QuoteLine>  $lines  every line that just became deliverable, all on the same status
     */
    private function notifyDeliverable(WorkOrder $workOrder, SupportCollection $lines, WorkOrderLinePayment $payment, User $actor): void
    {
        $recipients = $this->recipients($workOrder, $actor);

        if ($recipients->isEmpty()) {
            return;
        }

        $notification = new WorkOrderLineDeliverableNotification(
            workOrderId: $workOrder->id,
            workOrderLabel: "{$workOrder->code} - {$workOrder->title}",
            productName: Product::query()->whereIn('id', $lines->pluck('product_id'))->orderBy('name')->pluck('name')->implode(', '),
            statusName: (string) $payment->status()->value('name'),
            actorName: $actor->name,
            workOrderDetails: RecordDetails::for($workOrder),
            clientName: $workOrder->quote?->opportunity?->registry?->name,
        );

        // Only once the write is durable: a rolled-back save must not notify.
        DB::afterCommit(fn () => $recipients->each->notify($notification));
    }

    /**
     * Supervisors and participants, deduplicated, without the actor.
     *
     * @return Collection<int, User>
     */
    private function recipients(WorkOrder $workOrder, User $actor): Collection
    {
        $ids = $workOrder->supervisors()->pluck('users.id')
            ->merge($workOrder->participants()->pluck('users.id'))
            ->unique()
            ->reject(fn (int $id): bool => $id === $actor->id);

        return User::query()->whereIn('id', $ids)->get();
    }
}
