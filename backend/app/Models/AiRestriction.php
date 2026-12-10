<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What the AI is forbidden for one role or one person (spec 0457, D-3): one row for each subject, `role_id` or
 * `user_id`. `null` is no setting; the row stays when every setting is removed, so author and date stay true.
 * The activity log has the restriction as its subject (D-6), so nothing appears in the history of the role or the person.
 */
#[Fillable(['role_id', 'user_id', 'read_forbidden', 'create_forbidden', 'update_forbidden', 'delete_forbidden', 'updated_by_id'])]
class AiRestriction extends Model
{
    use LogsModelActivity;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'read_forbidden' => 'boolean',
            'create_forbidden' => 'boolean',
            'update_forbidden' => 'boolean',
            'delete_forbidden' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }
}
