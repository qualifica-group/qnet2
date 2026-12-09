<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\FilterViewVisibility;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * Who can see a saved filter (spec 0455 D-4): the owner (`user_id`), every
 * user when `shared`, only the recipients when `users`. Shared by
 * TableFilterView and ReportFilterView; the recipients live in
 * `<singular table>_recipients` (`<singular table>_id`, `user_id`).
 */
trait SharesWithRecipients
{
    /**
     * @return BelongsToMany<User, $this>
     */
    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, Str::singular($this->getTable()).'_recipients')->withTimestamps();
    }

    public function isVisibleTo(User $actor): bool
    {
        return match ($this->visibility) {
            FilterViewVisibility::Shared => true,
            FilterViewVisibility::Users => $this->user_id === $actor->id
                || $this->recipients()->whereKey($actor->id)->exists(),
            FilterViewVisibility::Private => $this->user_id === $actor->id,
        };
    }

    /**
     * Replace the recipients: kept only for `users`, emptied otherwise (D-6).
     *
     * @param  array<int, int>  $recipientIds
     */
    public function syncRecipients(array $recipientIds): void
    {
        $this->recipients()->sync($this->visibility === FilterViewVisibility::Users ? $recipientIds : []);
    }

    /**
     * The actor's own filters, every `shared` one, and the `users` ones the
     * actor is a recipient of.
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $actor): void
    {
        $query->where(function (Builder $query) use ($actor): void {
            $query->where('user_id', $actor->id)
                ->orWhere('visibility', FilterViewVisibility::Shared->value)
                ->orWhere(fn (Builder $query) => $query
                    ->where('visibility', FilterViewVisibility::Users->value)
                    ->whereHas('recipients', fn (Builder $query) => $query->whereKey($actor->id)));
        });
    }
}
