<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiTurnErrorCode;
use App\Services\AiAssistant\Costs\AiCallUsage;
use App\Services\AiAssistant\Costs\AiPriceCeiling;
use App\Services\AiAssistant\Costs\AiReservation;
use App\Services\AiAssistant\Costs\AiSpendLedger;
use App\Services\AiAssistant\Costs\AiSpendLimitReached;
use App\Services\AiAssistant\Credentials\AiServiceCredentialService;
use App\Services\AiAssistant\Model\AiModelClients;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use App\Services\AiAssistant\Settings\OpenRouterCatalog;
use App\Services\AiAssistant\Settings\OpenRouterCatalogUnavailableException;
use Throwable;

/**
 * One model call inside the cost ledger (spec 0433, D-7): the price ceiling of the allowed
 * endpoints prices the reservation and goes to OpenRouter as `provider.max_price`, the call
 * runs, then the real cost replaces the reservation. A failure before any of the response arrived
 * frees it; one after part of it arrived, or an unknown one, is settled (declared cost, else the reservation).
 * The call itself goes through the adapter of the service in force; a failure of the adapter becomes
 * the fixed error code of the turn.
 */
final class MeteredModelCall implements TurnModelCall
{
    public function __construct(
        private readonly AiModelClients $clients,
        private readonly OpenRouterCatalog $catalog,
        private readonly AiSpendLedger $ledger,
        private readonly AiServiceCredentialService $credentials,
    ) {}

    /**
     * @param  callable(string): void  $onText
     *
     * @throws AgentModelException the model could not be reached or failed
     * @throws AgentTurnLimitException a monthly cap stops the turn, before the call or after its cost
     */
    public function call(AgentRun $run, AiEffectiveSettings $settings, TurnPrompt $prompt, callable $onText): ModelResponse
    {
        $parameters = $settings->operatingParameters;

        // Step 1: the ceiling price of the endpoints the routing allows
        try {
            $prices = $this->catalog->priceCeiling($settings->modelId, (bool) $settings->routing['zdr']);
        } catch (OpenRouterCatalogUnavailableException) {
            throw new AgentModelException(AiTurnErrorCode::ModelUnavailable);
        }

        // Evaluated before the reservation: an error here is not a call that may have been billed
        $request = $this->request($run, $settings, $prompt, $prices, $this->catalog->supportsReasoning($settings->modelId));

        // Step 2: reserve the highest cost this call can have; over a cap, no call is made
        $bytes = strlen((string) json_encode([$prompt->system, NeutralHistory::toArray($prompt->messages), $request->tools], JSON_UNESCAPED_UNICODE));

        try {
            $reservation = $this->ledger->reserve($run->turn->userMessage, $bytes, $request->maxOutputTokens, $prices, $parameters);
        } catch (AiSpendLimitReached $limit) {
            throw new AgentTurnLimitException($this->codeFor($limit->scope));
        }

        // Step 3: the call; a failure before any byte of the response charges nothing, one after it
        // may have been charged: it is settled with the declared cost, or the reservation, and flagged
        try {
            $response = $this->clients->for($settings->service)->complete($request, $onText);
        } catch (ModelCallException $exception) {
            $this->settleFailure($run, $request->modelId, $reservation, $exception->responseStarted, $exception->usage);

            if ($exception->kind === ModelFailureKind::KeyRejected) {
                // 401 or 403: the settings page shows the error until the admin changes the key
                $this->credentials->markRejected($settings->service);

                throw new AgentModelException(AiTurnErrorCode::KeyRejected);
            }

            throw new AgentModelException($exception->brokenStream ? AiTurnErrorCode::StreamError : AiTurnErrorCode::ModelUnavailable);
        } catch (Throwable $exception) {
            // Unknown failure: the provider may already have billed, so the reservation (the upper bound) is charged
            $this->settleFailure($run, $request->modelId, $reservation, true, new NormalizedTokenUsage);

            throw $exception;
        }

        // Step 4: the real cost replaces the reservation
        $usage = AiCallUsage::fromNormalized($response->model ?? $request->modelId, $response->provider, $response->usage);
        $settlement = $this->ledger->settle($reservation, $usage);
        $run->addUsage($usage);

        if ($settlement->limitReached !== null) {
            throw new AgentTurnLimitException($this->codeFor($settlement->limitReached));
        }

        return $response;
    }

    /**
     * The request in the neutral format, with the operating parameters of the snapshot. The routing carries
     * the price ceiling of the reservation, so a dearer endpoint is never used; the reasoning is limited under
     * `max_tokens` only for a model that declares it (a key it does not declare would exclude providers).
     */
    private function request(AgentRun $run, AiEffectiveSettings $settings, TurnPrompt $prompt, AiPriceCeiling $prices, bool $limitReasoning): ModelRequest
    {
        $parameters = $settings->operatingParameters;
        $maxTokens = (int) $parameters->get('agent.max_output_tokens');
        $reasoningMaxTokens = min((int) $parameters->get('agent.reasoning_max_tokens'), $maxTokens - 1);

        return new ModelRequest(
            modelId: $settings->modelId,
            system: $prompt->system,
            messages: $prompt->messages,
            tools: $prompt->tools,
            maxOutputTokens: $maxTokens,
            timeoutSeconds: (int) $parameters->get('timeout_seconds'),
            connectTimeoutSeconds: (int) $parameters->get('connect_timeout_seconds'),
            reasoningEffort: $settings->reasoningEffort,
            preferredProvider: $settings->preferredProvider,
            routing: $settings->routing + ['max_price' => $prices->maxPrice()],
            reasoningMaxTokens: $limitReasoning && $reasoningMaxTokens >= 1 ? $reasoningMaxTokens : null,
            sessionId: (string) $run->turn->ai_conversation_id,
        );
    }

    private function settleFailure(AgentRun $run, string $modelId, AiReservation $reservation, bool $responseStarted, NormalizedTokenUsage $declared): void
    {
        if (! $responseStarted) {
            $this->ledger->release($reservation);

            return;
        }

        $usage = AiCallUsage::fromNormalized($modelId, null, $declared);
        $this->ledger->settle($reservation, $usage);
        $run->addUsage($usage);
    }

    private function codeFor(string $scope): AiTurnErrorCode
    {
        return $scope === AiSpendLimitReached::SCOPE_PERSON ? AiTurnErrorCode::LimitPerson : AiTurnErrorCode::LimitTotal;
    }
}
