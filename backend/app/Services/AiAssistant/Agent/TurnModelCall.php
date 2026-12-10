<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use Illuminate\Container\Attributes\Bind;

/**
 * The single point where the turn calls the model (spec 0456): the turn and the summary of the memory
 * both go through it. It reserves and settles the cost around the call and answers with what the model
 * said; the way it reaches the model (one model, or a chain of fallbacks) is its own business.
 */
#[Bind(MeteredModelCall::class)]
interface TurnModelCall
{
    /**
     * @param  callable(string): void  $onText
     *
     * @throws AgentModelException the model could not be reached or failed
     * @throws AgentTurnLimitException a monthly cap stops the turn, before the call or after its cost
     */
    public function call(AgentRun $run, AiEffectiveSettings $settings, TurnPrompt $prompt, callable $onText): ModelResponse;
}
