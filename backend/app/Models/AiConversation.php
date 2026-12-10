<?php

namespace App\Models;

use App\Enums\AiTurnStatus;
use App\Models\Abstracts\BaseModel;
use App\Services\AiAssistant\Costs\AiTurnOutcomeArchive;
use Database\Factories\AiConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/**
 * Per-user AI assistant conversation (spec 0347, D-5).
 *
 * The DB cascade removes the messages but fires no model event, so the
 * attachment binaries on disk would be orphaned: always remove a conversation
 * through deleteWithFiles().
 */
#[Fillable(['user_id', 'title', 'last_message_at', 'summary', 'summary_count', 'summary_through_message_id'])]
class AiConversation extends BaseModel
{
    /** @use HasFactory<AiConversationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'int',
            'last_message_at' => 'datetime',
            'summary_count' => 'int',
            'summary_through_message_id' => 'int',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class)->orderBy('id');
    }

    public function turns(): HasMany
    {
        return $this->hasMany(AiTurn::class);
    }

    /**
     * The turn that is not final yet (queued, running or waiting for a confirmation), if any.
     */
    public function activeTurn(): HasOne
    {
        return $this->hasOne(AiTurn::class)->whereIn('status', AiTurnStatus::activeValues())->latest('id');
    }

    /**
     * The newest turn, whatever its status: its closed preview is shown again when the conversation is reopened.
     */
    public function lastTurn(): HasOne
    {
        return $this->hasOne(AiTurn::class)->latestOfMany();
    }

    /**
     * Delete the conversation, its messages, their attachment rows and files.
     * Each message is deleted through Eloquent so HasAttachments removes the
     * binaries (AC-016, AC-017).
     */
    public function deleteWithFiles(): void
    {
        DB::transaction(function (): void {
            // The turns go with the conversation, the cost ledger stays: keep what the report counts
            app(AiTurnOutcomeArchive::class)->archive($this);
            $this->messages()->get()->each->delete();
            $this->delete();
        });
    }
}
