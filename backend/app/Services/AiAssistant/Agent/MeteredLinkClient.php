<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiService;
use App\Enums\AiTurnErrorCode;
use App\Enums\AiTurnStatus;
use App\Models\AiTurn;
use App\Services\AiAssistant\Catalog\ModelCatalog;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Costs\AiPriceCeiling;
use App\Services\AiAssistant\Costs\AiReservation;
use App\Services\AiAssistant\Costs\AiReservationTokenCap;
use App\Services\AiAssistant\Costs\AiSpendLedger;
use App\Services\AiAssistant\Costs\AiSpendLimitHit;
use App\Services\AiAssistant\Costs\AiSpendLimitReached;
use App\Services\AiAssistant\Model\AiModelClient;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use App\Services\AiAssistant\Settings\AiReasoningLevel;
use Throwable;

/**
 * One link of the chain inside the cost ledger (spec 0433, D-7): the price ceiling of the model of the
 * request prices the reservation (for OpenRouter it also goes out as `provider.max_price`), the call runs,
 * then the real cost replaces the reservation. How a service prices a call is its `LinkPricing`. A failure before any of the response arrived frees it; one after
 * part of it arrived, or an unknown one, is settled (declared cost, else the reservation). Each model of the
 * chain is metered on its own, so the cost lands on the model that was called.
 */
final class MeteredLinkClient implements AiModelClient
{
    public function __construct(
        private readonly AiModelClient $inner,
        private readonly AgentRun $run,
        private readonly AiEffectiveSettings $settings,
        private readonly ModelCatalog $catalog,
        private readonly AiSpendLedger $ledger,
        private readonly LinkPricing $pricing,
    ) {}

    public function service(): AiService
    {
        return $this->inner->service();
    }

    /**
     * @throws AgentModelException the price of the model is unknown
     * @throws AgentTurnLimitException a monthly cap stops the call, before it or after its cost
     */
    public function complete(ModelRequest $request, ?callable $onText = null): ModelResponse
    {
        // Step 1: the ceiling price of the model; a direct service without a saved price stops here, with no call
        $prices = $this->ceiling($request->modelId);
        $model = $this->model($request->modelId);
        $request = $this->priced($request, $this->pricing->routing($prices), $model);

        // Step 2: reserve the highest cost this call can have; over a cap, no call is made
        $reservation = $this->reserve($request, $prices);

        // Step 3: the call; a failure before any byte of the response charges nothing, one after it
        // may have been charged: it is settled with the declared cost, or the reservation, and flagged
        $streamed = false;
        $watched = function (string $fragment) use ($onText, &$streamed): void {
            $streamed = true;
            if ($onText !== null) {
                $onText($fragment);
            }
        };

        try {
            $response = $this->inner->complete($request, $watched);
        } catch (ModelCallException $exception) {
            // The counters of a stream cut half way stop at its first events (Anthropic: output near zero): unless
            // the service declared the cost itself, the call is settled as of unknown cost
            $partial = $exception->brokenStream && $exception->usage->reportedCostUsd === null;
            $this->settleFailure($request->modelId, $reservation, $exception->responseStarted, $partial ? new NormalizedTokenUsage : $exception->usage);
            if ($streamed && $exception->kind->movesToNextModel()) {
                $this->dropPartialText();
            }

            throw $exception;
        } catch (Throwable $exception) {
            // Unknown failure: the provider may already have billed, so the reservation (the upper bound) is charged
            $this->settleFailure($request->modelId, $reservation, true, new NormalizedTokenUsage);

            throw $exception;
        }

        // Step 4: the real cost replaces the reservation
        $usage = $this->pricing->usage($request->modelId, $response->provider, $response->usage, $response->model);
        $settlement = $this->ledger->settle($reservation, $usage);
        $this->run->addUsage($usage, $settlement->entry->cost_usd);

        if ($settlement->limit !== null) {
            throw $this->limitStop($settlement->limit, callMade: true, response: $response);
        }

        return $response;
    }

    /**
     * Inside the chain a missing price is an attempt in the register, and the turn ends with the fixed price
     * error; a model the service does not list (withdrawn, no endpoint the routing allows) is an outage of the
     * attempt, so the chain moves to the next model (ADR 0031, rule 1).
     *
     * @throws ModelCallException no price saved for the model, or the model is not available
     */
    private function ceiling(string $modelId): AiPriceCeiling
    {
        try {
            return $this->pricing->ceiling($modelId);
        } catch (AgentModelException $exception) {
            throw match ($exception->errorCode) {
                AiTurnErrorCode::ModelPriceMissing => new ModelCallException(ModelFailureKind::PriceMissing),
                AiTurnErrorCode::ModelUnavailable => new ModelCallException(ModelFailureKind::Outage),
                default => $exception,
            };
        }
    }

    private function reserve(ModelRequest $request, AiPriceCeiling $prices): AiReservation
    {
        $bytes = strlen((string) json_encode([$request->system, NeutralHistory::toArray($request->messages), $request->tools], JSON_UNESCAPED_UNICODE));

        try {
            return $this->ledger->reserve($this->run->turn->userMessage, $bytes, $request->maxOutputTokens, $prices, $this->settings->operatingParameters);
        } catch (AiSpendLimitReached $limit) {
            throw $this->limitStop($limit->hit);
        }
    }

    /** A limit at zero is told apart from one that resets: no reset lifts it, so the text has no date. */
    private function limitStop(AiSpendLimitHit $hit, bool $callMade = false, ?ModelResponse $response = null): AgentTurnLimitException
    {
        $code = match (true) {
            $hit->zero => AiTurnErrorCode::LimitBlocked,
            $hit->scope === AiSpendLimitReached::SCOPE_PERSON => AiTurnErrorCode::LimitPerson,
            $hit->scope === AiSpendLimitReached::SCOPE_FUNCTION => AiTurnErrorCode::LimitFunction,
            default => AiTurnErrorCode::LimitTotal,
        };

        return new AgentTurnLimitException($code, $callMade, $hit->zero ? null : $hit->resetsAt, $hit->functionName, $response);
    }

    /** The catalog entry of the model, null when the catalog cannot say: then the turn maximum prices the reservation. */
    private function model(string $modelId): ?ModelDescriptor
    {
        try {
            return $this->catalog->find($modelId);
        } catch (ModelCatalogUnavailableException) {
            return null;
        }
    }

    /**
     * A request without a level (a reserve) to a model that cannot go without reasoning takes the default
     * level of that model; any other keeps what it has, and `routing` gets the service's price limits. The
     * output maximum is lowered to what the model can produce: it is sent as it is reserved, so a call never
     * outgrows its reservation.
     */
    private function priced(ModelRequest $request, array $routing, ?ModelDescriptor $model): ModelRequest
    {
        return new ModelRequest(
            $request->modelId,
            $request->system,
            $request->messages,
            $request->tools,
            $model === null ? $request->maxOutputTokens : AiReservationTokenCap::outputTokens($model, $request->maxOutputTokens),
            $request->timeoutSeconds,
            $request->connectTimeoutSeconds,
            $request->reasoningEffort ?? ($model?->reasoningRequired ? AiReasoningLevel::defaultFor($model) : null),
            $request->preferredProviders,
            routing: $request->routing + $routing,
            sessionId: $request->sessionId,
        );
    }

    /** The text of a model that failed after it began is not the answer: the next model starts the text again. */
    private function dropPartialText(): void
    {
        $this->run->text = '';
        AiTurn::query()->whereKey($this->run->turn->id)->where('status', AiTurnStatus::Running)->update(['assistant_text' => '']);
    }

    private function settleFailure(string $modelId, AiReservation $reservation, bool $responseStarted, NormalizedTokenUsage $declared): void
    {
        if (! $responseStarted) {
            $this->ledger->release($reservation);

            return;
        }

        $usage = $this->pricing->usage($modelId, null, $declared);
        $this->run->addUsage($usage, $this->ledger->settle($reservation, $usage)->entry->cost_usd);
    }
}
