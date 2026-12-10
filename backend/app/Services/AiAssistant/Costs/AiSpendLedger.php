<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Models\AiAssistantSetting;
use App\Models\AiConversation;
use App\Models\AiCostEntry;
use App\Models\AiCostReservation;
use App\Models\AiMessage;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use App\Services\AiAssistant\Settings\AiOperatingParameters;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Cost ledger and spend limits of the assistant (spec 0433, D-7 and D-10; spec 0458). The turn calls, around
 * every model call: `reserve()` before, then exactly one of `settle()` (the response, or a failure
 * that carries a cost) or `release()` (a failure without cost).
 *
 * The limits hold under concurrent turns because `reserve()` runs in one transaction whose first statement
 * locks the settings row: every reservation queues there, then sums spent + open reservations. MySQL: the
 * row lock of an `UPDATE`. SQLite (tests): the same write makes the transaction a writer, serialized on the
 * whole database file.
 */
class AiSpendLedger
{
    public const string SIGNAL_COST_ABOVE_RESERVATION = 'cost_above_reservation';

    public const string SIGNAL_COST_MISSING = 'cost_missing';

    public const string SIGNAL_RESERVATION_EXPIRED = 'reservation_expired';

    private const string EXPIRED_MODEL_ID = 'unknown';

    public function __construct(
        private readonly AiAssistantSettingsService $settings,
        private readonly AiSpendRule $rule,
    ) {}

    /**
     * Reserve the guaranteed maximum cost of one model call for the turn started by $turnMessage.
     *
     * @param  int  $requestBytes  UTF-8 bytes of the messages and tools sent
     * @param  int  $maxTokens  `max_tokens` of the call (reasoning limited under it)
     * @param  AiOperatingParameters|null  $parameters  margin and lifetime of reservations in force (default: the configured ones)
     *
     * @throws AiSpendLimitReached when spent + reserved + this reservation would pass a limit
     */
    public function reserve(AiMessage $turnMessage, int $requestBytes, int $maxTokens, AiPriceCeiling $prices, ?AiOperatingParameters $parameters = null): AiReservation
    {
        $parameters ??= new AiOperatingParameters;
        $userId = (int) AiConversation::query()->whereKey($turnMessage->ai_conversation_id)->value('user_id');
        $amount = $prices->upperBoundUsd($requestBytes, $maxTokens, (int) $parameters->get('costs.input_margin_tokens'));
        $settingId = $this->settings->current()->getKey();
        $functionIds = array_map('intval', $turnMessage->business_function_ids ?? []);

        $reservation = DB::transaction(function () use ($settingId, $userId, $amount, $turnMessage, $parameters, $functionIds): AiCostReservation {
            // Step 1: queue behind every other reservation; no read comes before the lock, so the sums see all that was committed
            $this->lock($settingId);
            // Step 2: book at the reserved amount the reservations of workers that never came back
            $this->expireStale($parameters);
            // Step 3: spent + reserved + new against each limit, with the limits as they are now
            $hit = $this->rule->exceeded(AiAssistantSetting::query()->findOrFail($settingId), $userId, $functionIds, $amount, AiCostReservation::query()->get(), now());
            if ($hit !== null) {
                throw new AiSpendLimitReached($hit);
            }

            return AiCostReservation::query()->create([
                'user_id' => $userId, 'amount_usd' => $amount,
                'conversation_id' => $turnMessage->ai_conversation_id, 'business_function_ids' => $functionIds,
            ]);
        });

        return new AiReservation($reservation->id, $userId, $turnMessage->ai_conversation_id, $functionIds, $amount);
    }

    /**
     * Replace the reservation with the real cost: ledger row and equal shares per business function.
     * A cost above the reservation is recorded as is and flagged.
     */
    public function settle(AiReservation $reservation, AiCallUsage $usage): AiSettlement
    {
        $reservation->close();
        $cost = $usage->costUsd ?? $reservation->amountUsd;
        $signal = match (true) {
            $usage->costUsd === null => self::SIGNAL_COST_MISSING,
            AiMoney::compare($cost, $reservation->amountUsd) > 0 => self::SIGNAL_COST_ABOVE_RESERVATION,
            default => null,
        };

        $entry = DB::transaction(function () use ($reservation, $usage, $cost, $signal): AiCostEntry {
            AiCostReservation::query()->whereKey($reservation->id)->delete();

            return $this->writeEntry($reservation, $usage, $cost, $signal);
        });

        if ($signal !== null) {
            Log::warning('AI assistant cost anomaly', ['signal' => $signal, 'entry_id' => $entry->id]);
        }

        // Reservations are not counted here: the question is whether what was spent has passed a limit
        $limit = $this->rule->exceeded($this->settings->current(), $reservation->userId, $reservation->functionIds, '0', new Collection, now());

        return new AiSettlement($entry, $limit?->scope, $limit);
    }

    /**
     * A reservation past the TTL belongs to a worker that died after the call: the provider may
     * have billed it, so it is closed at the reserved amount (an upper bound) as a cost row with
     * a fixed signal, never dropped. A real settle arriving later is booked on top (prudent: the
     * limits only ever see more spend, never less). Runs inside the reserving transaction.
     */
    private function expireStale(AiOperatingParameters $parameters): void
    {
        $stale = AiCostReservation::query()
            ->where('created_at', '<', now()->subMinutes((int) $parameters->get('costs.reservation_ttl_minutes')))
            ->orderBy('id')->get();

        foreach ($stale as $row) {
            // Only the transaction that deletes the row books it
            if (AiCostReservation::query()->whereKey($row->id)->delete() === 0) {
                continue;
            }
            $reservation = new AiReservation(
                $row->id, $row->user_id, $row->conversation_id,
                array_map('intval', $row->business_function_ids ?? []), $row->amount_usd,
            );
            $usage = new AiCallUsage(self::EXPIRED_MODEL_ID, null, 0, 0, 0, 0, null);
            $entry = $this->writeEntry($reservation, $usage, $row->amount_usd, self::SIGNAL_RESERVATION_EXPIRED);
            Log::warning('AI assistant cost anomaly', ['signal' => self::SIGNAL_RESERVATION_EXPIRED, 'entry_id' => $entry->id]);
        }
    }

    /** Free the reservation of a call that failed without a cost. */
    public function release(AiReservation $reservation): void
    {
        $reservation->close();
        AiCostReservation::query()->whereKey($reservation->id)->delete();
    }

    /**
     * The one point every reservation passes through: a write that changes nothing on the settings row,
     * so the row lock (MySQL) or the write lock of the file (SQLite) is taken before anything is read.
     */
    private function lock(int|string $settingId): void
    {
        DB::table('ai_assistant_settings')->where('id', $settingId)->update(['id' => DB::raw('id')]);
    }

    private function writeEntry(AiReservation $reservation, AiCallUsage $usage, string $cost, ?string $signal): AiCostEntry
    {
        $entry = AiCostEntry::query()->create([
            'user_id' => $reservation->userId,
            'conversation_id' => $reservation->conversationId,
            'model_id' => $usage->modelId,
            'provider' => $usage->provider,
            'input_tokens' => $usage->inputTokens,
            'output_tokens' => $usage->outputTokens,
            'cached_tokens' => $usage->cachedTokens,
            'reasoning_tokens' => $usage->reasoningTokens,
            'cost_usd' => $cost,
            'reserved_usd' => $reservation->amountUsd,
            'signal' => $signal,
            'incurred_on' => now()->setTimezone((string) config('ai-assistant.costs.period_timezone'))->toDateString(),
        ]);

        // "No function" is a single share with a null function id
        $functionIds = $reservation->functionIds === [] ? [null] : $reservation->functionIds;
        foreach (AiMoney::split($cost, count($functionIds)) as $i => $share) {
            $entry->shares()->create(['business_function_id' => $functionIds[$i], 'cost_usd' => $share]);
        }

        return $entry;
    }
}
