<?php

declare(strict_types=1);

namespace App\Services\PurchaseRequests;

use App\DataObjects\Notes\NoteSubject;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Notes\Contracts\DescribesNoteSubject;
use App\Notes\PermissionGatedNotable;
use App\Support\Notes\NoteSubjectFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The `purchase-requests` notable_types descriptor (spec 0312, D-2): the notes
 * thread of an RDA, readable under the same two conditions as
 * PurchaseRequestPolicy::view — `purchase-requests.view` AND the visibility
 * scope, delegated to PurchaseRequestVisibilityScope on the record side.
 */
final class PurchaseRequestNotable extends PermissionGatedNotable implements DescribesNoteSubject
{
    public function modelClass(): string
    {
        return PurchaseRequest::class;
    }

    public function label(Model $record): string
    {
        /** @var PurchaseRequest $record */
        return "RDA {$record->getKey()} — {$record->subject}";
    }

    /**
     * Spec 0466: the customer and the commessa the RDA is for.
     */
    public function subject(Model $record, User $viewer, ?int $quoteId): NoteSubject
    {
        /** @var PurchaseRequest $record */
        $record->loadMissing(['customer:id,name', 'workOrder:id,code,title']);

        return new NoteSubject($this->label($record), [
            'customer' => $record->customer?->name,
            'work_order' => NoteSubjectFields::codeAndTitle($record->workOrder?->code, $record->workOrder?->title),
        ]);
    }

    protected function viewPermission(): string
    {
        return 'purchase-requests.view';
    }

    protected function detailPath(Model $record): string
    {
        return '/purchase-requests/'.$record->getKey();
    }

    protected function isVisibleTo(User $user, Model $record): bool
    {
        return $record instanceof PurchaseRequest && PurchaseRequestVisibilityScope::isVisibleTo($user, $record);
    }

    /**
     * isVisibleTo() over the permission holders: `viewAll`, or one of the
     * requester, the function manager and the author.
     */
    protected function narrowReaders(Builder $holders, Model $record): void
    {
        /** @var PurchaseRequest $record */
        $linkedIds = array_values(array_filter([$record->requester_id, $record->function_manager_id, $record->created_by]));
        $viewAllExists = $this->permissionExists(PurchaseRequestVisibilityScope::VIEW_ALL_PERMISSION);

        $holders->where(function (Builder $access) use ($linkedIds, $viewAllExists): void {
            $access->whereIn('id', $linkedIds)
                ->when($viewAllExists, fn (Builder $tiers) => $tiers->orWhere(
                    fn (Builder $viewAll) => $viewAll->permission(PurchaseRequestVisibilityScope::VIEW_ALL_PERMISSION),
                ));
        });
    }
}
