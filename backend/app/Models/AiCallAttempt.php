<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One model called by the chain of fallbacks and how it ended (spec 0456). No relation to User or
 * AiConversation, like the cost ledger: the row outlives both.
 */
#[Fillable(['user_id', 'conversation_id', 'model_id', 'outcome', 'duration_ms', 'incurred_on'])]
class AiCallAttempt extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'int',
            'conversation_id' => 'int',
            'duration_ms' => 'int',
            'incurred_on' => 'date',
        ];
    }
}
