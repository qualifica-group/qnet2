<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Spend limit of one business function or one person (spec 0458): the amounts and the last reset. The
 * limit of the company lives in the settings row.
 */
#[Fillable(['business_function_id', 'user_id', 'amount_usd', 'member_amount_usd', 'reset_at', 'reset_by_id', 'updated_by_id'])]
class AiSpendLimit extends Model
{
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
}
