<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiService;
use App\Enums\AiTurnErrorCode;
use App\Models\AiCallAttempt;
use App\Models\AiConversation;
use App\Services\AiAssistant\Catalog\ModelCatalogs;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Costs\AiDirectCostCalculator;
use App\Services\AiAssistant\Costs\AiSpendLedger;
use App\Services\AiAssistant\Credentials\AiServiceCredentialService;
use App\Services\AiAssistant\Fallback\ChainPosition;
use App\Services\AiAssistant\Fallback\FallbackAttempt;
use App\Services\AiAssistant\Fallback\FallbackChain;
use App\Services\AiAssistant\Fallback\FallbackLink;
use App\Services\AiAssistant\Model\AiModelClients;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use App\Services\AiAssistant\Settings\AiReasoningLevel;
use Illuminate\Container\Attributes\Singleton;
use WeakMap;

/**
 * One model call of the turn, down the chain of fallbacks (spec 0456, ADR 0031): the main model first, a
 * reserve only after an outage, none after a rejected key or a bad request, none after the end of the turn
 * time. Each model of the chain is metered on its own by `MeteredLinkClient`; the chain of a turn lives as
 * long as its run, so a round starts from the model that answered the last one and the tools already run are
 * never repeated. A failure of the chain becomes the fixed error code of the turn, and every attempt is
 * written to the attempts register. One instance per process (the turn and the summary of its memory share the
 * chain of a run); the chains are kept per run, so turns never see each other's. A turn that waits for a
 * confirmation and resumes is a new run: its chain starts again from the main model, at most one attempt more.
 */
#[Singleton]
final class MeteredModelCall implements TurnModelCall
{
    /** @var WeakMap<AgentRun, FallbackChain> */
    private WeakMap $chains;

    public function __construct(
        private readonly AiModelClients $clients,
        private readonly ModelCatalogs $catalogs,
        private readonly AiSpendLedger $ledger,
        private readonly AiServiceCredentialService $credentials,
        private readonly AiDirectCostCalculator $calculator,
        private readonly DirectModelPriceService $directPrices,
    ) {
        $this->chains = new WeakMap;
    }

    /**
     * @param  callable(string): void  $onText
     *
     * @throws AgentModelException the model could not be reached or failed
     * @throws AgentTurnLimitException a monthly cap stops the turn, before the call or after its cost
     */
    public function call(AgentRun $run, AiEffectiveSettings $settings, TurnPrompt $prompt, callable $onText): ModelResponse
    {
        $chain = $this->chains[$run] ??= $this->chain($run, $settings);
        $before = count($chain->attempts());
        $usedKey = $this->credentials->fingerprint($settings->service);

        try {
            return $chain->complete($this->request($run, $settings, $prompt), $onText);
        } catch (ModelCallException $exception) {
            if ($exception->kind === ModelFailureKind::KeyRejected) {
                // 401 or 403: the settings page shows the error until the admin changes the key
                $this->credentials->markRejected($settings->service, $usedKey);
            }

            throw new AgentModelException($this->codeFor($exception, $run, $settings));
        } finally {
            $this->record($run, array_slice($chain->attempts(), $before));
        }
    }

    private function chain(AgentRun $run, AiEffectiveSettings $settings): FallbackChain
    {
        $client = $this->clients->for($settings->service);
        $catalog = $this->catalogs->for($settings->service);
        $pricing = $this->pricing($settings);
        $links = array_map(
            fn (ChainPosition $position): FallbackLink => new FallbackLink(
                $position->modelId,
                new MeteredLinkClient($client, $run, $settings, $catalog, $this->ledger, $pricing),
                $position->reasoningEffort,
                $position->preferredProviders,
            ),
            $settings->chain(),
        );

        return new FallbackChain($links, $run->startedAt - $run->carriedSeconds + (int) $settings->operatingParameters->get('agent.max_turn_seconds'));
    }

    private function pricing(AiEffectiveSettings $settings): LinkPricing
    {
        return $settings->service === AiService::OpenRouter
            ? new OpenRouterLinkPricing($this->catalogs->openRouter(), (bool) $settings->routing['zdr'])
            : new DirectLinkPricing($settings->service, $this->calculator, $this->directPrices);
    }

    /**
     * The request to the main model in the neutral format, with the operating parameters of the snapshot; the
     * chain turns it into the request of each reserve, which carry the level and provider of their own position.
     */
    private function request(AgentRun $run, AiEffectiveSettings $settings, TurnPrompt $prompt): ModelRequest
    {
        $parameters = $settings->operatingParameters;

        return new ModelRequest(
            modelId: $settings->modelId,
            system: $prompt->system,
            messages: $prompt->messages,
            tools: $prompt->tools,
            maxOutputTokens: (int) $parameters->get('agent.max_output_tokens'),
            timeoutSeconds: (int) $parameters->get('timeout_seconds'),
            connectTimeoutSeconds: (int) $parameters->get('connect_timeout_seconds'),
            reasoningEffort: $this->reasoningLevel($settings),
            preferredProviders: $settings->preferredProviders,
            routing: $settings->routing,
            sessionId: (string) $run->turn->ai_conversation_id,
        );
    }

    /** The level of the main model: the saved one if it allows it, else its default; none when the catalog cannot say. */
    private function reasoningLevel(AiEffectiveSettings $settings): ?string
    {
        try {
            $main = $this->catalogs->for($settings->service)->find($settings->modelId);
        } catch (ModelCatalogUnavailableException) {
            return null;
        }

        return $main === null ? null : AiReasoningLevel::requestOption($main, $settings->reasoningEffort, true)['effort'] ?? null;
    }

    private function codeFor(ModelCallException $exception, AgentRun $run, AiEffectiveSettings $settings): AiTurnErrorCode
    {
        return match (true) {
            $exception->kind === ModelFailureKind::KeyRejected => AiTurnErrorCode::KeyRejected,
            $exception->kind === ModelFailureKind::BadRequest => AiTurnErrorCode::ModelBadRequest,
            $exception->kind === ModelFailureKind::PriceMissing => AiTurnErrorCode::ModelPriceMissing,
            $run->elapsedSeconds() >= (int) $settings->operatingParameters->get('agent.max_turn_seconds') => AiTurnErrorCode::TurnTimeout,
            $exception->brokenStream => AiTurnErrorCode::StreamError,
            default => AiTurnErrorCode::ModelUnavailable,
        };
    }

    /**
     * @param  list<FallbackAttempt>  $attempts
     */
    private function record(AgentRun $run, array $attempts): void
    {
        $userId = (int) AiConversation::query()->whereKey($run->turn->ai_conversation_id)->value('user_id');

        foreach ($attempts as $attempt) {
            AiCallAttempt::query()->create([
                'user_id' => $userId,
                'conversation_id' => $run->turn->ai_conversation_id,
                'model_id' => $attempt->modelId,
                'outcome' => $attempt->outcome->value,
                'duration_ms' => $attempt->durationMs,
                'incurred_on' => now()->toDateString(),
            ]);
        }
    }
}
