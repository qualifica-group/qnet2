<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The spend limit of one business function or one person (spec 0458): one row per subject, `business_function_id` or
 * `user_id`. `null` is no limit. The activity log has the limit as its subject, so nothing appears in the history of the person.
 */
#[Fillable(['business_function_id', 'user_id', 'amount_usd', 'member_amount_usd', 'reset_at', 'reset_by_id', 'updated_by_id'])]
class AiSpendLimit extends Model
{
    use LogsModelActivity;

    /** Validation of every dollar amount of a limit: empty is no limit, zero is blocked. */
    public const array AMOUNT_RULES = ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999.99'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_usd' => 'decimal:2',
            'member_amount_usd' => 'decimal:2',
            'reset_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resetBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reset_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }
}
