<?php

use App\Enums\AiMessageRole;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use App\Services\AiAssistant\Costs\AiCallUsage;
use App\Services\AiAssistant\Costs\AiPriceCeiling;
use App\Services\AiAssistant\Costs\AiSpendMeter;
use App\Services\AiAssistant\Costs\AiSpendSubject;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;

/*
|--------------------------------------------------------------------------
| AI spend ledger helpers (spec 0458)
|--------------------------------------------------------------------------
| Shared by tests/Feature/AiAssistant/Costs/*: a helper used by more than one file lives here.
*/

/** 0.001 $ per input token, 0.002 per output token (exaggerated: the caps have cent precision): 1000 bytes + 500 tokens bound to 3 $. */
function aic_prices(string $request = '0'): AiPriceCeiling
{
    return new AiPriceCeiling('0.001', '0.002', $request);
}

function aic_caps(?string $person, ?string $total): void
{
    app(AiAssistantSettingsService::class)->current()->update([
        'spend_cap_person_usd' => $person,
        'spend_cap_total_usd' => $total,
    ]);
}

/** A message that starts a turn for $user (the business functions are photographed on save). */
function aic_turn_message(?User $user = null): AiMessage
{
    $conversation = AiConversation::factory()->create(['user_id' => ($user ?? User::factory()->create())->id]);

    return AiMessage::factory()->create(['ai_conversation_id' => $conversation->id, 'role' => AiMessageRole::User]);
}

/** What the cost ledger says the subject has spent in its current period. */
function aic_spent(AiSpendSubject $subject): string
{
    return app(AiSpendMeter::class)->spent($subject, app(AiAssistantSettingsService::class)->current(), now());
}

function aic_usage(string $cost = '0.001', int $in = 100, int $out = 50): AiCallUsage
{
    return new AiCallUsage('acme/model', 'AcmeCloud', $in, $out, 10, 5, $cost);
}
