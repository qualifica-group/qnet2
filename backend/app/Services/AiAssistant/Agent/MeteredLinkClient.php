<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiService;
use App\Enums\AiTurnErrorCode;
use App\Enums\AiTurnStatus;
use App\Models\AiTurn;
use App\Services\AiAssistant\Catalog\ModelCatalog;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Costs\AiReservation;
use App\Services\AiAssistant\Costs\AiReservationTokenCap;
use App\Services\AiAssistant\Costs\AiSpendLedger;
use App\Services\AiAssistant\Costs\AiSpendLimitReached;
use App\Services\AiAssistant\Model\AiModelClient;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Model\NormalizedTokenUsage;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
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
        $prices = $this->pricing->ceiling($request->modelId);

        $request = $this->priced($request, $this->pricing->routing($prices));

        // Step 2: reserve the highest cost this call can have; over a cap, no call is made
        $bytes = strlen((string) json_encode([$request->system, NeutralHistory::toArray($request->messages), $request->tools], JSON_UNESCAPED_UNICODE));

        try {
            $reservation = $this->ledger->reserve($this->run->turn->userMessage, $bytes, $this->reservedTokens($request), $prices, $this->settings->operatingParameters);
        } catch (AiSpendLimitReached $limit) {
            throw new AgentTurnLimitException($limit->scope === AiSpendLimitReached::SCOPE_PERSON ? AiTurnErrorCode::LimitPerson : AiTurnErrorCode::LimitTotal);
        }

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
            $this->settleFailure($request->modelId, $reservation, $exception->responseStarted, $exception->usage);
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
        $usage = $this->pricing->usage($response->model ?? $request->modelId, $response->provider, $response->usage);
        $settlement = $this->ledger->settle($reservation, $usage);
        $this->run->addUsage($usage);

        if ($settlement->limitReached !== null) {
            throw new AgentTurnLimitException($settlement->limitReached === AiSpendLimitReached::SCOPE_PERSON ? AiTurnErrorCode::LimitPerson : AiTurnErrorCode::LimitTotal);
        }

        return $response;
    }

    /**
     * The reservation is priced with the highest output the turn can have, reasoning included, lowered to what
     * the model can produce; the turn maximum when the catalog cannot say.
     */
    private function reservedTokens(ModelRequest $request): int
    {
        try {
            $model = $this->catalog->find($request->modelId);
        } catch (ModelCatalogUnavailableException) {
            $model = null;
        }

        return $model === null ? $request->maxOutputTokens : AiReservationTokenCap::outputTokens($model, $request->maxOutputTokens);
    }

    private function priced(ModelRequest $request, array $routing): ModelRequest
    {
        return new ModelRequest(
            $request->modelId,
            $request->system,
            $request->messages,
            $request->tools,
            $request->maxOutputTokens,
            $request->timeoutSeconds,
            $request->connectTimeoutSeconds,
            $request->reasoningEffort,
            $request->preferredProvider,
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
        $this->ledger->settle($reservation, $usage);
        $this->run->addUsage($usage);
    }
}
