<?php

declare(strict_types=1);

namespace App\Services\WorkOrders;

use App\Models\Note;
use App\Models\Product;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPaymentStatus;

/**
 * Writes the payment status changes of a commessa's lines as a note in its
 * thread (user request 2026-12-17: the legacy QNet logged "ha cambiato lo
 * stato pagamento in: X" among the commessa's notes). One note per save,
 * authored by the actor, one item per line with its product and the status
 * before and after: a bulk save of ten lines is one note, not ten.
 *
 * Written in the actor's language, as if they had typed it, straight through
 * the model like WorkOrderNoteSynchronizer: the payment write is already
 * authorized and the note carries no mentions. Callers run it inside the
 * payment transaction, so a rolled-back save leaves no note.
 */
final class WorkOrderPaymentStatusNote
{
    /**
     * @param  array<int, array{product_id: ?int, from: ?int, to: ?int}>  $changes  only lines whose status actually changed
     */
    public function record(WorkOrder $workOrder, array $changes, User $actor): void
    {
        if ($changes === []) {
            return;
        }

        // Step 1: the names of the statuses and products involved, two queries in all
        $statuses = WorkOrderPaymentStatus::query()
            ->whereIn('id', array_filter(array_merge(array_column($changes, 'from'), array_column($changes, 'to'))))
            ->pluck('name', 'id');
        $products = Product::query()->whereIn('id', array_filter(array_column($changes, 'product_id')))->pluck('name', 'id');

        // Step 2: the note on the commessa
        $note = new Note(['body' => $this->body($changes, $statuses->all(), $products->all())]);
        $note->notable_type = $workOrder->getMorphClass();
        $note->notable_id = $workOrder->id;
        $note->user_id = $actor->id;
        $note->save();
    }

    /**
     * @param  array<int, array{product_id: ?int, from: ?int, to: ?int}>  $changes
     * @param  array<int, string>  $statuses  name by id
     * @param  array<int, string>  $products  name by id
     */
    private function body(array $changes, array $statuses, array $products): string
    {
        $items = '';
        foreach ($changes as $change) {
            $product = e($products[$change['product_id']] ?? '');
            $from = e($this->statusName($change['from'], $statuses));
            $to = e($this->statusName($change['to'], $statuses));
            $items .= "<li>{$product}: {$from} → <strong>{$to}</strong></li>";
        }

        return '<p>'.e(__('Payment status changed:'))."</p><ul>{$items}</ul>";
    }

    /**
     * @param  array<int, string>  $statuses
     */
    private function statusName(?int $statusId, array $statuses): string
    {
        return $statusId === null ? __('No status') : ($statuses[$statusId] ?? __('No status'));
    }
}
