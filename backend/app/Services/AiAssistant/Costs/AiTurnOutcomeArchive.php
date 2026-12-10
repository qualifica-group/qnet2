<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Enums\AiTurnStatus;
use App\Models\AiConversation;
use Illuminate\Support\Facades\DB;

/**
 * Keeps what the cost report counts of the final turns of a conversation about to be deleted: the
 * turns cascade with it, the cost ledger does not. Day, status and error code only, never content.
 */
class AiTurnOutcomeArchive
{
    /** The day a turn counts on: the day it ended, like its cost (a turn that never finished: the day it was created). */
    public const string DAY_EXPRESSION = 'DATE(COALESCE(finished_at, created_at))';

    /** Statuses that are an outcome of the report; a turn still queued, running or waiting has none, a cancelled one is not a request. */
    public const array OUTCOME_STATUSES = [AiTurnStatus::Completed->value, AiTurnStatus::Failed->value, AiTurnStatus::LimitReached->value];

    public function archive(AiConversation $conversation): void
    {
        $turns = DB::table('ai_turns')
            ->where('ai_conversation_id', $conversation->id)
            ->whereIn('status', self::OUTCOME_STATUSES)
            ->selectRaw(self::DAY_EXPRESSION.' as day, status, error_code');

        DB::table('ai_archived_turn_outcomes')->insertUsing(['day', 'status', 'error_code'], $turns);
    }
}
